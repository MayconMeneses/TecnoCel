<?php

use App\Domain\Identity\RecentPasswordRequiredException;
use App\Domain\ServiceOrders\Labels\LabelSize;
use App\Domain\ServiceOrders\Labels\OrderLabelPdf;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\Settings\Actions\UpdateOrderLabels;
use App\Domain\Settings\Models\StoreSettings;
use App\Livewire\Settings\OrderLabelForm;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\PlatformFixture;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\TransitionFixture as T;

// D-104: etiqueta com QR Code para colar no aparelho, opcional por loja.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

function usarEtiqueta(int $loja, ?LabelSize $tamanho): void
{
    F::em($loja, function () use ($loja, $tamanho) {
        $s = StoreSettings::query()->first() ?? new StoreSettings;
        $s->forceFill(['store_id' => $loja, 'order_label_size' => $tamanho])->save();
    });
}

it('vem desligada: sem botao na OS nem na lista, e o endereco da etiqueta responde 404', function () {
    $os = S::criar(F::LOJA_A);
    C::como(S::atendente());

    $this->get(route('ordens.show', $os->public_id))->assertOk()->assertDontSee('Etiqueta do aparelho');
    $this->get(route('ordens.index'))->assertOk()->assertDontSee('Ler etiqueta');
    $this->get(route('ordens.etiqueta', $os->public_id))->assertNotFound();
});

it('ligada: botoes aparecem e o PDF sai no tamanho escolhido, sem guardar em cache', function (LabelSize $tamanho) {
    usarEtiqueta(F::LOJA_A, $tamanho);
    $os = S::criar(F::LOJA_A);
    C::como(S::atendente());

    $this->get(route('ordens.show', $os->public_id))->assertOk()->assertSee('Etiqueta do aparelho');
    $this->get(route('ordens.index'))->assertOk()->assertSee('Ler etiqueta');
    $r = $this->get(route('ordens.etiqueta', $os->public_id))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect($r->headers->get('Cache-Control'))->toContain('no-store');
    $pdf = (string) $r->getContent();
    preg_match('/MediaBox \[0\.000 0\.000 ([\d.]+) ([\d.]+)\]/', $pdf, $m);
    expect(round((float) $m[1] / 72 * 25.4))->toBe((float) $tamanho->width())
        ->and(round((float) $m[2] / 72 * 25.4))->toBe((float) $tamanho->height())
        ->and(preg_match_all('#/Type /Page\b(?!s)#', $pdf))->toBe(1);
})->with(LabelSize::cases());

it('traz OS e aparelho escapados e nenhum dado do cliente; o QR leva ao endereco da ordem', function () {
    $cliente = C::criar(F::LOJA_A, 'Maria Etiqueta', '(85) 98888-7777');
    $os = S::criar(F::LOJA_A, ['imei' => S::IMEI_VALIDO, 'defect' => 'Tela preta', 'model' => 'A15 <b>x</b>'], $cliente);
    $html = F::em(F::LOJA_A, fn () => app(OrderLabelPdf::class)->html(ServiceOrder::query()->findOrFail($os->id), LabelSize::Medium));

    expect($html)->toContain($os->protocol())->toContain('data:image/png;base64,')
        ->not->toContain('Maria')->not->toContain('98888')->not->toContain(S::IMEI_VALIDO)->not->toContain('Tela preta')->not->toContain('<b>x</b>')
        ->and(OrderLabelPdf::address($os))->toBe(route('ordens.show', $os->public_id));
});

it('outra loja recebe 404; o tecnico ve a OS mas nao imprime; visitante vai ao login', function () {
    usarEtiqueta(F::LOJA_A, LabelSize::Medium);
    usarEtiqueta(F::LOJA_B, LabelSize::Medium);
    $os = S::criar(F::LOJA_A);
    $daB = S::criar(F::LOJA_B);
    $url = route('ordens.etiqueta', $os->public_id);

    $this->get($url)->assertRedirect(route('login'));
    C::como(S::atendente());
    $this->get(route('ordens.etiqueta', $daB->public_id))->assertNotFound();
    $tecnico = T::tecnico();
    S::atribuir($os, $tecnico);
    C::como($tecnico);
    $this->get($url)->assertForbidden();
});

it('so quem gerencia a loja liga, com senha recente, e a mudanca fica na auditoria', function () {
    $admin = T::admin();
    $atendente = S::atendente();
    $mudar = fn ($ator, $t) => F::em(F::LOJA_A, fn () => app(UpdateOrderLabels::class)->handle($ator, $t));

    expect(fn () => $mudar($atendente, LabelSize::Small))->toThrow(AuthorizationException::class);
    $mudar($admin, LabelSize::Small);
    $mudar($admin, null);
    $evento = collect(PlatformFixture::eventosDaLoja(F::LOJA_A))->where('type', 'store_order_labels_changed')->last();
    expect(json_decode($evento->context, true))->toMatchArray(['previous' => '40x25', 'new' => null]);
    R::senhaVencida();
    expect(fn () => $mudar($admin, LabelSize::Small))->toThrow(RecentPasswordRequiredException::class);
});

it('a tela liga, desliga e recusa tamanho fora da lista; o banco tambem recusa', function () {
    $admin = T::admin();
    F::em(F::LOJA_A, function () use ($admin): void {
        $this->actingAs($admin);
        Livewire::test(OrderLabelForm::class)->assertSet('size', '')
            ->set('size', '60x40')->call('save')->assertHasNoErrors()->assertSee('Etiqueta ligada: 60 x 40 mm.')
            ->set('size', '10x10')->call('save')->assertHasErrors('size')
            ->set('size', '')->call('save')->assertHasNoErrors()->assertSee('Etiqueta desligada.');
    });
    expect(fn () => F::em(F::LOJA_A, fn () => DB::table('store_settings')->where('store_id', F::LOJA_A)->update(['order_label_size' => '10x10'])))->toThrow(QueryException::class);
});

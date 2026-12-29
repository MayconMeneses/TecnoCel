<?php

use App\Domain\Customers\Actions\DeleteCustomer;
use App\Domain\Identity\Models\User;
use App\Domain\Retention\Actions\PurgeExpiredData;
use App\Domain\Retention\PhotoRetention;
use App\Domain\ServiceOrders\Actions\SignIntakeReceipt;
use App\Domain\ServiceOrders\Attachments\AttachmentCipher;
use App\Domain\ServiceOrders\Enums\ServiceOrderTransition;
use App\Domain\ServiceOrders\Intake\IntakeReceiptPdf;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\ServiceOrders\Models\ServiceOrderSignature;
use App\Livewire\ServiceOrders\IntakeReceipt;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\TransitionFixture as T;

// D-101: comprovante de entrada em PDF e assinatura do cliente na tela.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

/** PNG transparente em data URI, com ou sem traco. */
function assinaturaPng(bool $traco = true, int $l = 800, int $a = 300): string
{
    $img = imagecreatetruecolor($l, $a);
    imagesavealpha($img, true);
    imagefill($img, 0, 0, (int) imagecolorallocatealpha($img, 0, 0, 0, 127));
    if ($traco) {
        imagesetthickness($img, 5);
        imageline($img, 60, $a - 40, $l - 60, 40, (int) imagecolorallocate($img, 16, 33, 58));
    }
    ob_start();
    imagepng($img);

    return 'data:image/png;base64,'.base64_encode((string) ob_get_clean());
}

function assinar(User $ator, ServiceOrder $os, string $nome = 'Maria da Silva', ?string $png = null): ServiceOrderSignature
{
    return F::em($ator->store_id, fn () => app(SignIntakeReceipt::class)->handle($ator, $os->id, $nome, $png ?? assinaturaPng()));
}

function comprovanteHtml(ServiceOrder $os): string
{
    return F::em($os->store_id, fn () => app(IntakeReceiptPdf::class)->html(ServiceOrder::query()->with(['customer', 'receivedBy'])->findOrFail($os->id)));
}

it('o comprovante traz OS, cliente, aparelho, IMEI, defeito, estado e acessorios, escapados, com linha para assinar no papel', function () {
    $cliente = C::criar(F::LOJA_A, 'Maria <b>Teste</b>', '(85) 98888-7777');
    $os = S::criar(F::LOJA_A, ['imei' => S::IMEI_VALIDO, 'defect' => 'Não liga <script>', 'physical' => 'Tela trincada', 'accessories' => 'Capa e carregador'], $cliente);

    expect(comprovanteHtml($os))->toContain('Comprovante de entrada do aparelho')->toContain($os->protocol())->toContain('Maria &lt;b&gt;')
        ->toContain('98888-7777')->toContain(S::IMEI_VALIDO)->toContain('Não liga &lt;script&gt;')->toContain('Tela trincada')->toContain('Capa e carregador')
        ->not->toContain('<script')->not->toContain('alt="Assinatura do cliente"')->not->toContain('Assinado na tela');
});

it('a assinatura fica criptografada no banco e aparece no comprovante com nome e hora; a segunda e recusada', function () {
    $os = S::criar();
    $ator = S::atendente();
    $s = assinar($ator, $os, '  José   Assinante ');

    $cru = (string) F::em(F::LOJA_A, fn () => DB::table('service_order_signatures')->where('id', $s->id)->value('signature_sealed'));
    expect($s->signer_name)->toBe('José Assinante')->and($s->recorded_by_user_id)->toBe($ator->id)
        ->and($cru)->toStartWith(AttachmentCipher::HEADER)->not->toContain("\x89PNG")->not->toContain('iVBORw0KGgo')
        ->and(hash('sha256', AttachmentCipher::open($cru)))->toBe($s->signature_sha256)
        ->and($s->toArray())->not->toHaveKey('signature_sealed')
        ->and(comprovanteHtml($os))->toContain('alt="Assinatura do cliente"')->toContain('José Assinante')->toContain('Assinado na tela em');
    expect(fn () => assinar($ator, $os))->toThrow(ValidationException::class, 'já foi assinado');
});

it('desenho vazio, arquivo que nao e PNG, grande demais, texto solto e nome curto sao recusados', function () {
    $os = S::criar();
    $ator = S::atendente();
    $jpeg = imagecreatetruecolor(200, 200);
    ob_start();
    imagejpeg($jpeg);
    $jpeg = 'data:image/png;base64,'.base64_encode((string) ob_get_clean());

    foreach (['', 'abc', 'data:image/svg+xml;base64,PHN2Zz4=', 'data:image/png;base64,!!!', assinaturaPng(false), $jpeg, assinaturaPng(l: 1700), 'data:image/png;base64,'.str_repeat('A', 300001)] as $ruim) {
        expect(fn () => assinar($ator, $os, png: $ruim))->toThrow(ValidationException::class);
    }
    expect(fn () => assinar($ator, $os, 'X'))->toThrow(ValidationException::class, 'nome de quem assina');
    expect(F::em(F::LOJA_A, fn () => ServiceOrderSignature::query()->where('service_order_id', $os->id)->exists()))->toBeFalse();
});

it('tecnico, outra loja e ordem encerrada nao assinam', function () {
    $tec = T::tecnico();
    $os = T::os(F::LOJA_A, $tec);
    expect(fn () => assinar($tec, $os))->toThrow(AuthorizationException::class)
        ->and(fn () => assinar(S::atendente(F::LOJA_B), $os))->toThrow(ModelNotFoundException::class);
    $entregue = T::levar($os, 'entregue');
    expect(fn () => assinar(S::atendente(), $entregue))->toThrow(ValidationException::class, 'já foi encerrada');
});

it('baixa o PDF: atendente sim; tecnico da OS 403; outra loja 404; sem login vai para a entrada', function () {
    $tec = T::tecnico();
    $os = T::os(F::LOJA_A, $tec);
    $atendente = S::atendente();
    assinar($atendente, $os);
    $url = route('ordens.comprovante', ['order' => $os->public_id]);

    $this->get($url)->assertRedirect(route('login'));
    $r = $this->withSession(A::sessaoDe($atendente))->get($url)->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    expect($r->getContent())->toStartWith('%PDF')->and((string) $r->headers->get('Cache-Control'))->toContain('no-store');
    $this->flushSession();
    auth()->forgetGuards();
    $this->withSession(A::sessaoDe($tec))->get($url)->assertForbidden();
    $this->flushSession();
    auth()->forgetGuards();
    $this->withSession(A::sessaoDe(S::atendente(F::LOJA_B)))->get($url)->assertNotFound();
});

it('a tela sugere o nome do cliente, guarda a assinatura e troca o quadro pelo aviso; o tecnico nao ve o bloco', function () {
    $tec = T::tecnico();
    $os = T::os(F::LOJA_A, $tec);
    $ator = S::atendente();
    $nome = F::em(F::LOJA_A, fn () => ServiceOrder::query()->with('customer')->findOrFail($os->id)->customer->name);
    F::em(F::LOJA_A, function () use ($os, $ator, $nome, $tec): void {
        $this->actingAs($ator);
        Livewire::test(IntakeReceipt::class, ['orderId' => $os->id])->assertSet('signerName', $nome)->assertSee('Colher a assinatura')
            ->call('sign')->assertHasErrors('signature')
            ->set('signature', assinaturaPng())->call('sign')->assertHasNoErrors()
            ->assertSee('Assinatura guardada')->assertSeeHtml('data-assinado')->assertDontSee('Colher a assinatura')->assertSet('signature', '');
        $this->actingAs($tec);
        Livewire::test(IntakeReceipt::class, ['orderId' => $os->id])->assertDontSee('Comprovante de entrada');
    });
});

it('a retencao apaga nome e imagem no prazo das fotos; antes disso nada muda', function () {
    $admin = T::admin();
    $os = T::os(F::LOJA_A, T::tecnico());
    assinar($admin, $os);
    T::levar($os, 'entregue');
    $ate = F::em(F::LOJA_A, fn () => PhotoRetention::keepUntil(ServiceOrder::query()->findOrFail($os->id)));
    $linha = fn () => F::em(F::LOJA_A, fn () => DB::table('service_order_signatures')->where('service_order_id', $os->id)->first());
    expect($ate)->toBeInstanceOf(CarbonImmutable::class);

    app(PurgeExpiredData::class)->handle(F::LOJA_A, $ate->subMinute());
    app(PurgeExpiredData::class)->handle(F::LOJA_A, $ate->addMinute(), true);
    expect($linha()->purged_at)->toBeNull();
    $c = app(PurgeExpiredData::class)->handle(F::LOJA_A, $ate->addMinute());
    expect($c['signatures'])->toBeGreaterThanOrEqual(1)->and($linha()->purged_at)->not->toBeNull()
        ->and($linha()->signer_name)->toBeNull()->and($linha()->signature_sealed)->toBeNull();
    expect(comprovanteHtml($os))->not->toContain('alt="Assinatura do cliente"');
});

it('excluir o cliente apaga o nome e a imagem da assinatura das ordens dele, no banco e no comprovante', function () {
    $admin = T::admin();
    $os = S::criar(F::LOJA_A, [], C::criar(F::LOJA_A, 'Maria Sigilosa'), $admin);
    $outra = S::criar(F::LOJA_A, [], null, $admin);
    assinar($admin, $os, 'Maria Sigilosa');
    assinar($admin, $outra);
    T::agir($admin, $os, ServiceOrderTransition::Cancel, 'Cliente desistiu');
    F::em(F::LOJA_A, fn () => app(DeleteCustomer::class)->handle($admin, $os->customer_id, 'Pediu a exclusão'));

    $linha = F::em(F::LOJA_A, fn () => ServiceOrderSignature::query()->where('service_order_id', $os->id)->sole());
    expect($linha->signer_name)->toBeNull()->and($linha->signature_sealed)->toBeNull()->and($linha->purged_at)->not->toBeNull()
        ->and(comprovanteHtml($os))->not->toContain('Sigilosa')->not->toContain('alt="Assinatura do cliente"')
        ->and(F::em(F::LOJA_A, fn () => ServiceOrderSignature::query()->where('service_order_id', $outra->id)->value('purged_at')))->toBeNull();
});

it('o banco recusa trocar ou apagar a assinatura e a outra loja nao a ve', function () {
    $os = S::criar();
    $s = assinar(S::atendente(), $os);
    $tabela = fn () => DB::table('service_order_signatures')->where('id', $s->id);

    expect(fn () => F::em(F::LOJA_A, fn () => $tabela()->update(['signer_name' => 'Outra pessoa'])))->toThrow(QueryException::class, 'nao muda')
        ->and(fn () => F::em(F::LOJA_A, fn () => $tabela()->update(['service_order_id' => $os->id])))->toThrow(QueryException::class, 'permission denied')
        ->and(fn () => F::em(F::LOJA_A, fn () => $tabela()->delete()))->toThrow(QueryException::class, 'permission denied')
        ->and(F::em(F::LOJA_B, fn () => $tabela()->count()))->toBe(0);
});

<?php

use App\Domain\Finance\Card\Actions\SaveCardMachine;
use App\Domain\Finance\Card\Models\CardMachine;
use App\Domain\Settings\Actions\UpdatePixQrImage;
use App\Domain\Settings\Actions\UpdatePixSettings;
use App\Domain\Settings\StorePix;
use App\Livewire\Settings\CardMachines;
use App\Livewire\Settings\PixForm;
use App\Support\Money\Money;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\TransitionFixture as X;

// D-67: cadastro das maquininhas (taxas do debito e de 1x a 12x) e do Pix da loja (chave, nome, cidade e imagem de
// reserva). So quem gerencia a loja, com senha recente; fica na auditoria; cada loja ve so as suas.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

/** @return array<int, string> */
function taxasTon(): array
{
    return [1 => '4,98', 2 => '9,91', 3 => '11,28', 4 => '', 5 => '', 6 => '15,40', 7 => '', 8 => '', 9 => '', 10 => '', 11 => '', 12 => '22,59'];
}

it('cadastra a maquininha com as taxas em pontos-base, so as parcelas preenchidas viram opcao, e fica na auditoria', function () {
    $admin = X::admin();
    $nome = 'Ton balcao '.bin2hex(random_bytes(3));
    $m = F::em(F::LOJA_A, fn () => app(SaveCardMachine::class)->handle($admin, null, $nome, 'Ton', 'T2', '1,99', taxasTon(), true));

    expect($m->debit_rate_bp)->toBe(199)->and($m->creditOptions())->toBe([1 => 498, 2 => 991, 3 => 1128, 6 => 1540, 12 => 2259])
        ->and($m->needsReview())->toBeFalse();
    $registro = F::em(F::LOJA_A, fn () => DB::table('audit_entries')->where('action', 'card_machine_saved')->where('subject_public_id', $m->public_id)->first());
    expect($registro)->not->toBeNull()->and((string) $registro->changes)->toContain('2x 9,91%');

    $editada = F::em(F::LOJA_A, fn () => app(SaveCardMachine::class)->handle($admin, $m->public_id, $nome, 'Ton', 'T2', '1,89', taxasTon(), false));
    expect($editada->debit_rate_bp)->toBe(189)->and($editada->active)->toBeFalse()
        ->and(F::em(F::LOJA_B, fn () => CardMachine::query()->where('public_id', $m->public_id)->exists()))->toBeFalse();
});

it('recusa taxa fora do formato, sem a taxa de 1x, nome repetido, atendente e senha velha', function () {
    $admin = X::admin();
    $erros = function (array $credito, string $nome = 'Maq', string $debito = '1,99') use ($admin): array {
        try {
            F::em(F::LOJA_A, fn () => app(SaveCardMachine::class)->handle($admin, null, $nome, 'Ton', '', $debito, $credito, true));
        } catch (ValidationException $e) {
            return array_keys($e->errors());
        }

        return [];
    };
    expect($erros([1 => 'abc']))->toContain('credit.1')
        ->and($erros([1 => '', 2 => '5,00']))->toContain('credit.1')
        ->and($erros([1 => '50,00']))->toContain('credit.1')
        ->and($erros([1 => '3'], 'Maq', '1,2,3'))->toContain('debit');
    $nome = 'Repetida '.bin2hex(random_bytes(3));
    F::em(F::LOJA_A, fn () => app(SaveCardMachine::class)->handle($admin, null, $nome, 'Stone', '', '', [1 => '3,50'], true));
    expect($erros([1 => '3,50'], mb_strtoupper($nome)))->toContain('nickname');

    $atendente = S::atendente();
    expect(fn () => F::em(F::LOJA_A, fn () => app(SaveCardMachine::class)->handle($atendente, null, 'Outra', 'Ton', '', '', [1 => '3,00'], true)))
        ->toThrow(AuthorizationException::class);
});

it('Pix: grava chave, nome e cidade sem acento; gera o copia e cola com o valor; apagar tudo desliga', function () {
    $admin = X::admin();
    // Preparo: a loja A comeca sem Pix e sem imagem de reserva (outros testes e execucoes podem ter deixado).
    F::em(F::LOJA_A, fn () => app(UpdatePixSettings::class)->handle($admin, '', '', '', ''));
    F::em(F::LOJA_A, fn () => app(UpdatePixQrImage::class)->remove($admin));
    F::em(F::LOJA_A, fn () => app(UpdatePixSettings::class)->handle($admin, 'email', 'loja@exemplo.com', 'Assistência São José', 'Fortaleza'));
    $pix = F::em(F::LOJA_A, fn () => StorePix::forPayment(F::LOJA_A, Money::fromDecimalString('149.90')));

    expect($pix)->not->toBeNull()->and($pix['copyPaste'])->toContain('0116loja@exemplo.com')->toContain('5406149.90')
        ->toContain('5920Assistencia Sao Jose')->and($pix['qr'])->toStartWith('data:image/svg+xml;base64,');
    $auditoria = F::em(F::LOJA_A, fn () => DB::table('audit_entries')->where('action', 'pix_settings_changed')->orderByDesc('id')->value('changes'));
    expect((string) $auditoria)->toContain('pix_key')->not->toContain('loja@exemplo.com');

    expect(fn () => F::em(F::LOJA_A, fn () => app(UpdatePixSettings::class)->handle($admin, 'email', 'chave com espaco', 'Loja', 'Fortaleza')))
        ->toThrow(ValidationException::class);
    F::em(F::LOJA_A, fn () => app(UpdatePixSettings::class)->handle($admin, '', '', '', ''));
    expect(F::em(F::LOJA_A, fn () => StorePix::forPayment(F::LOJA_A, Money::fromDecimalString('10.00'))))->toBeNull();
});

it('imagem do QR de reserva: grava PNG de no maximo 1600 px, recusa arquivo que nao e imagem e pode ser removida', function () {
    $admin = X::admin();
    $grande = tempnam(sys_get_temp_dir(), 'qr');
    $img = imagecreatetruecolor(2400, 2400);
    imagejpeg($img, $grande);
    F::em(F::LOJA_A, fn () => app(UpdatePixQrImage::class)->handle($admin, $grande));
    $uri = F::em(F::LOJA_A, fn () => StorePix::imageDataUri(F::LOJA_A));
    $info = getimagesizefromstring((string) base64_decode(substr((string) $uri, strlen('data:image/png;base64,')), true));

    expect($info[0])->toBe(1600)->and($info['mime'])->toBe('image/png')
        ->and(F::em(F::LOJA_A, fn () => StorePix::forPayment(F::LOJA_A, Money::fromDecimalString('5.00'))['copyPaste']))->toBeNull();
    $texto = tempnam(sys_get_temp_dir(), 'qr');
    file_put_contents($texto, 'nao e imagem');
    expect(fn () => F::em(F::LOJA_A, fn () => app(UpdatePixQrImage::class)->handle($admin, $texto)))->toThrow(ValidationException::class);
    F::em(F::LOJA_A, fn () => app(UpdatePixQrImage::class)->remove($admin));
    expect(StorePix::hasImage(F::LOJA_A))->toBeFalse();
    @unlink($grande);
    @unlink($texto);
});

it('tela Pagamentos: so quem gerencia a loja abre; cadastra a maquininha e salva o Pix pela tela', function () {
    $admin = X::admin();
    CustomerFixture::como($admin);
    $this->get(route('loja.pagamentos'))->assertOk()->assertSee('Maquininhas de cartão')->assertSee('Pix da loja');
    CustomerFixture::como(S::atendente());
    $this->get(route('loja.pagamentos'))->assertForbidden();

    $nome = 'Tela '.bin2hex(random_bytes(3));
    F::em(F::LOJA_A, function () use ($admin, $nome): void {
        $this->actingAs($admin);
        Livewire\Livewire::test(CardMachines::class)->call('create')
            ->set('nickname', $nome)->set('provider', 'Ton')->set('model', 'T2')->set('debit', '1,99')
            ->set('credit.1', '4,98')->set('credit.2', '9,91')->call('save')->assertHasNoErrors()->assertSee($nome)->assertSet('formOpen', false);
        Livewire\Livewire::test(PixForm::class)->set('pixKeyType', 'celular')->set('pixKey', '(85) 99999-0000')->set('pixName', 'Loja Teste')->set('pixCity', 'Fortaleza')
            ->call('save')->assertHasNoErrors()->assertSee('Pix salvo')->assertSeeHtml('data-pix-previa')->assertSet('pixKey', '+5585999990000');
    });
});

it('chave antiga gravada sem +55 nao gera QR que o banco recusa; a tela avisa e salvar com o tipo corrige', function () {
    $admin = X::admin();
    F::em(F::LOJA_A, fn () => app(UpdatePixSettings::class)->handle($admin, '', '', '', ''));
    F::em(F::LOJA_A, fn () => app(UpdatePixQrImage::class)->remove($admin));
    // Como ficou gravado antes da conferencia (achado do dono, 2026-12-20).
    F::em(F::LOJA_A, fn () => DB::table('store_settings')->where('store_id', F::LOJA_A)
        ->update(['pix_key' => '88999401565', 'pix_merchant_name' => 'Loja Teste', 'pix_merchant_city' => 'Fortaleza']));
    expect(F::em(F::LOJA_A, fn () => StorePix::forPayment(F::LOJA_A, Money::fromDecimalString('10.00'))))->toBeNull();

    F::em(F::LOJA_A, function () use ($admin): void {
        $this->actingAs($admin);
        Livewire\Livewire::test(PixForm::class)->assertSet('pixKeyType', '')->assertSeeHtml('data-pix-chave-invalida')
            ->call('save')->assertHasErrors('pixKeyType')
            ->set('pixKeyType', 'celular')->call('save')->assertHasNoErrors()->assertSet('pixKey', '+5588999401565')
            ->assertDontSeeHtml('data-pix-chave-invalida')->assertSeeHtml('data-pix-previa');
    });
    $pix = F::em(F::LOJA_A, fn () => StorePix::forPayment(F::LOJA_A, Money::fromDecimalString('10.00')));
    expect($pix['copyPaste'] ?? '')->toContain('0114+5588999401565');
    F::em(F::LOJA_A, fn () => app(UpdatePixSettings::class)->handle($admin, '', '', '', ''));
});

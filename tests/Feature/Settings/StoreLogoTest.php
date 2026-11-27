<?php

use App\Domain\AuditTrail\Models\AuditEntry;
use App\Domain\Finance\Actions\RecordStoreSale;
use App\Domain\Finance\WarrantyTermPdf;
use App\Domain\Identity\RecentPasswordRequiredException;
use App\Domain\Settings\Actions\UpdateStoreLogo;
use App\Domain\Settings\StoreLogo;
use App\Livewire\Settings\StoreLogoForm;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\ImageFixture as I;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\StockFixture as K;
use Tests\Support\TransitionFixture as X;

// D-57: logotipo da loja em "Dados da loja": recodificado e reduzido, guardado por loja fora da pasta publica, e
// impresso no canto direito do cabecalho do termo de garantia. So administrador, com senha recente; fica na auditoria.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

it('salva o logotipo recodificado (JPEG, ate 600 px) so na pasta da loja e registra na auditoria', function () {
    $admin = X::admin();
    F::em(F::LOJA_A, fn () => app(UpdateStoreLogo::class)->handle($admin, I::arquivo(I::png(1200, 400))));

    $uri = StoreLogo::dataUri(F::LOJA_A);
    $bytes = base64_decode(substr((string) $uri, strlen('data:image/jpeg;base64,')));
    $info = getimagesizefromstring($bytes);
    expect($uri)->toStartWith('data:image/jpeg;base64,')->and($info[2] ?? null)->toBe(IMAGETYPE_JPEG)
        ->and($info[0] ?? 0)->toBe(600)->and($info[1] ?? 0)->toBe(200)
        ->and(StoreLogo::path(F::LOJA_A))->toBe('store-logos/'.F::LOJA_A.'.jpg')
        ->and(F::em(F::LOJA_A, fn () => AuditEntry::query()->where('action', 'store_logo_changed')->where('user_id', $admin->id)->exists()))->toBeTrue();
});

it('corta as bordas brancas: o desenho no meio de uma imagem com margem larga ocupa o logotipo', function () {
    $admin = X::admin();
    $img = imagecreatetruecolor(1000, 1000);
    imagefill($img, 0, 0, (int) imagecolorallocate($img, 255, 255, 255));
    imagefilledrectangle($img, 300, 450, 699, 549, (int) imagecolorallocate($img, 10, 90, 200));   // desenho de 400 x 100
    ob_start();
    imagepng($img);
    F::em(F::LOJA_A, fn () => app(UpdateStoreLogo::class)->handle($admin, I::arquivo((string) ob_get_clean())));

    $info = getimagesizefromstring(base64_decode(substr((string) StoreLogo::dataUri(F::LOJA_A), strlen('data:image/jpeg;base64,'))));
    // A recodificacao em JPEG deixa alguns pixels de borda borrada em volta do desenho; o corte tira a margem de 300 px.
    expect($info[0] ?? 0)->toBeGreaterThanOrEqual(398)->toBeLessThanOrEqual(420)
        ->and($info[1] ?? 0)->toBeGreaterThanOrEqual(98)->toBeLessThanOrEqual(120);
});

it('logo transparente com letras brancas (feito para fundo escuro) vai sobre fundo escuro; logo escuro fica no branco', function () {
    $admin = X::admin();
    // Moldura (so o contorno) num fundo transparente: depois do corte, o centro da imagem e sempre o fundo.
    $logo = function (int $r, int $g, int $b): string {
        $img = imagecreatetruecolor(800, 400);
        imagealphablending($img, false);
        imagesavealpha($img, true);
        imagefill($img, 0, 0, (int) imagecolorallocatealpha($img, 0, 0, 0, 127));
        imagesetthickness($img, 12);
        imagerectangle($img, 200, 100, 599, 299, (int) imagecolorallocatealpha($img, $r, $g, $b, 0));
        ob_start();
        imagepng($img);

        return (string) ob_get_clean();
    };
    $centro = function (): array {
        $img = imagecreatefromstring(base64_decode(substr((string) StoreLogo::dataUri(F::LOJA_A), strlen('data:image/jpeg;base64,'))));

        return imagecolorsforindex($img, imagecolorat($img, intdiv(imagesx($img), 2), intdiv(imagesy($img), 2)));
    };

    F::em(F::LOJA_A, fn () => app(UpdateStoreLogo::class)->handle($admin, I::arquivo($logo(255, 255, 255))));
    $fundo = $centro();
    expect($fundo['red'])->toBeLessThan(40)->and($fundo['green'])->toBeLessThan(40)->and($fundo['blue'])->toBeLessThan(40);

    F::em(F::LOJA_A, fn () => app(UpdateStoreLogo::class)->handle($admin, I::arquivo($logo(20, 40, 160))));
    $fundo = $centro();
    expect($fundo['red'])->toBeGreaterThan(200)->and($fundo['green'])->toBeGreaterThan(200)->and($fundo['blue'])->toBeGreaterThan(200);
});

it('recusa arquivo que nao e imagem, atendente e senha vencida', function () {
    $admin = X::admin();
    $atd = S::atendente();
    expect(fn () => F::em(F::LOJA_A, fn () => app(UpdateStoreLogo::class)->handle($admin, I::arquivo('isto nao e uma imagem'))))->toThrow(ValidationException::class)
        ->and(fn () => F::em(F::LOJA_A, fn () => app(UpdateStoreLogo::class)->handle($atd, I::arquivo(I::png()))))->toThrow(AuthorizationException::class);
    R::senhaVencida();
    expect(fn () => F::em(F::LOJA_A, fn () => app(UpdateStoreLogo::class)->handle($admin, I::arquivo(I::png()))))->toThrow(RecentPasswordRequiredException::class);
});

it('o termo de garantia leva o logotipo da loja no cabecalho; sem ele, a logo do sistema', function () {
    $admin = X::admin();
    $cliente = C::criar(F::LOJA_A);
    $venda = F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)->handle($admin, 'device', '', '1', '900,00', '', 'pix',
        ['brand' => 'Motorola', 'model' => 'G54', 'condition' => 'new', 'imei' => K::imei()], '', $cliente->public_id));

    F::em(F::LOJA_A, fn () => app(UpdateStoreLogo::class)->remove($admin));
    $sem = F::em(F::LOJA_A, fn () => app(WarrantyTermPdf::class)->render($venda->refresh()));
    F::em(F::LOJA_A, fn () => app(UpdateStoreLogo::class)->handle($admin, I::arquivo(I::jpeg(300, 120))));
    $com = F::em(F::LOJA_A, fn () => app(WarrantyTermPdf::class)->render($venda->refresh()));

    // D-62: sem o logotipo da loja o termo leva a logo do sistema; com ele, o da loja substitui.
    $padrao = 'data:image/jpeg;base64,'.base64_encode((string) file_get_contents(resource_path(StoreLogo::DEFAULT_TERM_LOGO)));
    expect(substr($sem, 0, 5))->toBe('%PDF-')->and($sem)->toContain('/Subtype /Image')
        ->and($com)->toContain('/Subtype /Image')
        ->and(F::em(F::LOJA_A, fn () => StoreLogo::termDataUri(F::LOJA_A)))->not->toBe($padrao);
    F::em(F::LOJA_A, fn () => app(UpdateStoreLogo::class)->remove($admin));
    expect(F::em(F::LOJA_A, fn () => StoreLogo::termDataUri(F::LOJA_A)))->toBe($padrao);
});

it('tela: o administrador envia e remove o logotipo em Dados da loja', function () {
    $admin = X::admin();

    F::em(F::LOJA_A, function () use ($admin): void {
        $this->actingAs($admin);
        Livewire::test(StoreLogoForm::class)
            ->set('logo', UploadedFile::fake()->createWithContent('logo.png', I::png(300, 300)))->call('save')
            ->assertHasNoErrors()->assertSee('Logotipo salvo')->assertSeeHtml('data:image/jpeg;base64,')
            ->call('remove')->assertSee('Logotipo removido')->assertSee('Nenhum logotipo cadastrado');
    });
});

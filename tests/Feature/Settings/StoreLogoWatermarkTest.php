<?php

use App\Domain\Finance\Actions\RecordStoreSale;
use App\Domain\Finance\WarrantyTermPdf;
use App\Domain\Settings\StoreLogo;
use App\Domain\Settings\StoreLogoWatermark;
use Illuminate\Support\Facades\Storage;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\StockFixture as K;
use Tests\Support\TransitionFixture as X;

// Termo de garantia: o logotipo da loja tambem vai como marca d'agua clara ocupando a folha (pedido do dono), centrado
// na area util do A4 e sem escurecer o texto. Logotipo feito para fundo escuro e invertido: nunca vira um bloco escuro.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

afterEach(fn () => Storage::disk(StoreLogo::DISK)->delete(StoreLogo::path(F::LOJA_B)));

/** Grava direto o JPEG do logotipo da loja B (o caminho e o mesmo que o UpdateStoreLogo usa). */
function logoDaLojaB(int $w, int $h, int $fundo, int $desenho): void
{
    $img = imagecreatetruecolor($w, $h);
    imagefill($img, 0, 0, (int) imagecolorallocate($img, $fundo, $fundo, $fundo));
    imagefilledrectangle($img, intdiv($w, 4), intdiv($h, 4), intdiv($w * 3, 4), intdiv($h * 3, 4), (int) imagecolorallocate($img, $desenho, $desenho, $desenho));
    ob_start();
    imagejpeg($img, null, 95);
    Storage::disk(StoreLogo::DISK)->put(StoreLogo::path(F::LOJA_B), (string) ob_get_clean());
}

/** @return array{0: int, 1: int, 2: int} menor tom, tom do canto e tom do centro da marca d'agua */
function tonsDaMarca(string $uri): array
{
    $img = imagecreatefromstring(base64_decode(substr($uri, strlen('data:image/png;base64,'))));
    [$w, $h] = [imagesx($img), imagesy($img)];
    $menor = 255;
    for ($x = 0; $x < $w; $x += 5) {
        for ($y = 0; $y < $h; $y += 5) {
            $menor = min($menor, imagecolorat($img, $x, $y) & 0xFF);
        }
    }

    return [$menor, imagecolorat($img, 0, 0) & 0xFF, imagecolorat($img, intdiv($w, 2), intdiv($h, 2)) & 0xFF];
}

it('sem logotipo da loja a marca d\'agua usa a logo do sistema; com logotipo, a da loja substitui (D-62)', function () {
    $padraoBytes = (string) file_get_contents(resource_path(StoreLogo::DEFAULT_TERM_LOGO));
    Storage::disk(StoreLogo::DISK)->delete(StoreLogo::path(F::LOJA_B));
    $padrao = StoreLogoWatermark::for(F::LOJA_B);
    logoDaLojaB(600, 240, 255, 30);
    $daLoja = StoreLogoWatermark::for(F::LOJA_B);

    expect($padrao)->not->toBeNull()->and(StoreLogo::dataUri(F::LOJA_B))->not->toBeNull()
        ->and(StoreLogo::termBytes(F::LOJA_B))->not->toBe($padraoBytes)
        ->and($daLoja['uri'] ?? '')->not->toBe($padrao['uri'] ?? '');
    Storage::disk(StoreLogo::DISK)->delete(StoreLogo::path(F::LOJA_B));
    expect(StoreLogo::dataUri(F::LOJA_B))->toBeNull()->and(StoreLogo::termBytes(F::LOJA_B))->toBe($padraoBytes);
});

it('logotipo largo ocupa a largura util da folha, centrado na altura; alto ocupa a altura, centrado na largura', function () {
    logoDaLojaB(600, 240, 255, 30);
    $largo = StoreLogoWatermark::for(F::LOJA_B);
    logoDaLojaB(150, 600, 255, 30);
    $alto = StoreLogoWatermark::for(F::LOJA_B);

    expect([$largo['width'], $largo['height'], $largo['top'], $largo['left']])->toBe([180.0, 72.0, 99.5, 0.0])
        ->and([$alto['width'], $alto['height'], $alto['top'], $alto['left']])->toBe([67.8, 271.0, 0.0, 56.1]);
});

it('a marca e clara: o desenho escuro vira cinza leve e o fundo branco continua branco', function () {
    logoDaLojaB(400, 200, 255, 0);
    [$menor, $canto, $centro] = tonsDaMarca(StoreLogoWatermark::for(F::LOJA_B)['uri']);

    // 12% do desenho: o preto vira por volta de 225; nada fica mais escuro que isso.
    expect($menor)->toBeGreaterThanOrEqual(220)->and($canto)->toBeGreaterThanOrEqual(250)->and($centro)->toBeLessThan(235);
});

it('logotipo sobre fundo escuro e invertido: o fundo fica branco e o desenho claro aparece em cinza', function () {
    logoDaLojaB(400, 200, 17, 255);
    [$menor, $canto, $centro] = tonsDaMarca(StoreLogoWatermark::for(F::LOJA_B)['uri']);

    expect($canto)->toBeGreaterThanOrEqual(250)->and($centro)->toBeLessThan(235)->and($menor)->toBeGreaterThanOrEqual(220);
});

it('o PDF do termo leva o logotipo do cabecalho e a marca d\'agua', function () {
    $admin = X::admin(F::LOJA_B);
    $cliente = C::criar(F::LOJA_B);
    $venda = F::em(F::LOJA_B, fn () => app(RecordStoreSale::class)->handle($admin, 'device', '', '1', '900,00', '', 'pix',
        ['brand' => 'Motorola', 'model' => 'G54', 'condition' => 'new', 'imei' => K::imei()], '', $cliente->public_id));
    logoDaLojaB(600, 240, 255, 30);

    $pdf = F::em(F::LOJA_B, fn () => app(WarrantyTermPdf::class)->render($venda->refresh()));

    // Conteudo de cada pagina (descomprimido): a marca d'agua e a primeira coisa desenhada, antes de qualquer texto,
    // e as duas paginas a tem (fica atras do texto e nao some na segunda folha).
    preg_match_all('/stream?
(.*?)?
endstream/s', $pdf, $m);
    $paginas = array_values(array_filter(array_map(fn (string $b): string => (string) @gzuncompress($b), $m[1]), fn (string $c): bool => str_contains($c, 'BT')));

    expect(substr($pdf, 0, 5))->toBe('%PDF-')->and(substr_count($pdf, '/Subtype /Image'))->toBeGreaterThanOrEqual(2)
        ->and($paginas)->toHaveCount(2);
    foreach ($paginas as $conteudo) {
        expect(strpos($conteudo, ' Do'))->not->toBeFalse()->toBeLessThan(strpos($conteudo, 'BT'));
    }
});

it('na venda, sem logotipo da loja, o aviso diz onde enviar; com logotipo, nao aparece', function () {
    $admin = X::admin(F::LOJA_B);
    $this->actingAs($admin);
    $aviso = fn (bool $tem): string => F::em(F::LOJA_B, fn () => view('livewire.finance.partials.aviso-logo', ['storeHasLogo' => $tem])->render());

    expect($aviso(false))->toContain('data-sem-logo')->toContain(route('loja.dados'))
        ->and($aviso(true))->not->toContain('data-sem-logo');
});

it('o fundo da marca d\'agua e transparente: nenhum retangulo cinza na folha, so o desenho', function () {
    logoDaLojaB(400, 200, 254, 0);
    $uri = StoreLogoWatermark::for(F::LOJA_B)['uri'] ?? '';
    $img = imagecreatefromstring(base64_decode(substr($uri, strlen('data:image/png;base64,'))));
    $transparente = imagecolortransparent($img);

    expect($transparente)->not->toBe(-1)
        ->and(imagecolorat($img, 0, 0))->toBe($transparente)->and(imagecolorat($img, 399, 199))->toBe($transparente)
        ->and(imagecolorat($img, 200, 100))->not->toBe($transparente);
});

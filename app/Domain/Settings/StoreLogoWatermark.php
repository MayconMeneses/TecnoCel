<?php

namespace App\Domain\Settings;

use GdImage;
use Illuminate\Support\Facades\Storage;

/**
 * Marca d'agua do termo de garantia: o logotipo da loja (D-57) em tons de cinza bem claros, ocupando a folha. E feita na
 * hora a partir do JPEG ja recodificado da loja, sem gravar nada. O logotipo feito para fundo escuro (letras claras sobre
 * fundo quase preto) e invertido antes, para virar desenho cinza sobre branco e nao um retangulo escuro na pagina.
 * A medida (em mm) cabe na area util da folha A4 e fica centrada, para o texto do termo continuar legivel por cima.
 */
final class StoreLogoWatermark
{
    /** Area util da folha A4 com as margens do termo (13 mm em cima e embaixo, 15 mm dos lados). */
    public const AREA_WIDTH_MM = 180.0;

    public const AREA_HEIGHT_MM = 271.0;

    /** Quanto do desenho sobra sobre o branco: 0 seria invisivel, 1 o logotipo original em cinza. */
    public const INTENSITY = 0.12;

    /** @return array{uri: string, width: float, height: float, top: float, left: float}|null */
    public static function for(int $storeId): ?array
    {
        $disco = Storage::disk(StoreLogo::DISK);
        if (! $disco->exists(StoreLogo::path($storeId))) {
            return null;
        }
        $img = @imagecreatefromstring((string) $disco->get(StoreLogo::path($storeId)));
        if ($img === false) {
            return null;
        }
        $png = self::fade($img);
        [$w, $h] = [imagesx($img), imagesy($img)];
        $largura = self::AREA_WIDTH_MM;
        $altura = $largura * $h / $w;
        if ($altura > self::AREA_HEIGHT_MM) {
            $altura = self::AREA_HEIGHT_MM;
            $largura = $altura * $w / $h;
        }

        return [
            'uri' => 'data:image/png;base64,'.base64_encode($png),
            'width' => round($largura, 1),
            'height' => round($altura, 1),
            'top' => round((self::AREA_HEIGHT_MM - $altura) / 2, 1),
            'left' => round((self::AREA_WIDTH_MM - $largura) / 2, 1),
        ];
    }

    private static function fade(GdImage $img): string
    {
        imagefilter($img, IMG_FILTER_GRAYSCALE);
        if (self::darkBackground($img)) {
            imagefilter($img, IMG_FILTER_NEGATE);
        }
        // Mistura sobre o branco: cada ponto fica em 255 - (255 - cinza) * INTENSITY.
        $branco = imagecreatetruecolor(imagesx($img), imagesy($img));
        imagefill($branco, 0, 0, (int) imagecolorallocate($branco, 255, 255, 255));
        imagecopymerge($branco, $img, 0, 0, 0, 0, imagesx($img), imagesy($img), (int) round(self::INTENSITY * 100));
        ob_start();
        imagepng($branco, null, 9);

        return (string) ob_get_clean();
    }

    /** Fundo escuro: os quatro cantos (onde nao ha desenho depois do corte de bordas) tem media abaixo de 128. */
    private static function darkBackground(GdImage $img): bool
    {
        [$w, $h] = [imagesx($img) - 1, imagesy($img) - 1];
        $soma = 0;
        foreach ([[0, 0], [$w, 0], [0, $h], [$w, $h]] as [$x, $y]) {
            $soma += imagecolorat($img, $x, $y) & 0xFF;
        }

        return $soma / 4 < 128;
    }
}

<?php

namespace App\Domain\ServiceOrders\Intake;

use GdImage;
use Illuminate\Validation\ValidationException;

/**
 * Desenho da assinatura que vem da tela (D-101): so PNG em data URI, com limite de tamanho e de dimensoes. O arquivo do
 * navegador nunca e guardado: a imagem e decodificada, achatada em fundo branco e regravada aqui. Quadro em branco (ou
 * so um toque) e recusado.
 */
final class SignatureImage
{
    private const PREFIXO = 'data:image/png;base64,';

    private const MAX_CHARS = 300000;

    private const MAX_LADO = 1600;

    private const LARGURA = 600;

    /** Pontos escuros (na imagem ja reduzida) a partir dos quais ha um traco de verdade. */
    private const MIN_TINTA = 150;

    /** PNG limpo da assinatura. */
    public static function fromDataUri(string $dados): string
    {
        if ($dados === '') {
            self::recusar('Peça ao cliente para assinar no quadro.');
        }
        $bytes = str_starts_with($dados, self::PREFIXO) && strlen($dados) <= self::MAX_CHARS
            ? base64_decode(substr($dados, strlen(self::PREFIXO)), true) : false;
        $info = is_string($bytes) ? @getimagesizefromstring($bytes) : false;
        if (! is_string($bytes) || ! is_array($info) || $info[2] !== IMAGETYPE_PNG || min($info[0], $info[1]) < 50 || max($info[0], $info[1]) > self::MAX_LADO) {
            self::recusar('Não foi possível ler a assinatura. Limpe o quadro e assine de novo.');
        }
        $origem = @imagecreatefromstring($bytes);
        if (! $origem instanceof GdImage) {
            self::recusar('Não foi possível ler a assinatura. Limpe o quadro e assine de novo.');
        }
        $final = self::achatar($origem);
        if (self::tinta($final) < self::MIN_TINTA) {
            self::recusar('A assinatura está em branco ou curta demais. Peça ao cliente para assinar no quadro.');
        }
        ob_start();
        imagepng($final, null, 9);

        return (string) ob_get_clean();
    }

    private static function achatar(GdImage $img): GdImage
    {
        [$l, $a] = [imagesx($img), imagesy($img)];
        $largura = min(self::LARGURA, $l);
        $altura = max(1, (int) floor($a * $largura / $l));
        $saida = imagecreatetruecolor($largura, $altura);
        imagefill($saida, 0, 0, (int) imagecolorallocate($saida, 255, 255, 255));
        imagealphablending($saida, true);
        imagecopyresampled($saida, $img, 0, 0, 0, 0, $largura, $altura, $l, $a);

        return $saida;
    }

    private static function tinta(GdImage $img): int
    {
        $total = 0;
        for ($y = 0, $a = imagesy($img); $y < $a; $y++) {
            for ($x = 0, $l = imagesx($img); $x < $l; $x++) {
                $total += ((imagecolorat($img, $x, $y) >> 8) & 0xFF) < 160 ? 1 : 0;
            }
        }

        return $total;
    }

    /** @return never */
    private static function recusar(string $mensagem): void
    {
        throw ValidationException::withMessages(['signature' => $mensagem]);
    }
}

<?php

namespace App\Domain\ServiceOrders\Attachments;

use GdImage;
use Illuminate\Validation\ValidationException;

/**
 * Valida e recodifica a foto (T-09, SEC-014): confere tamanho, tipo real e largura x altura ANTES de decodificar,
 * aplica a orientacao do EXIF, achata a transparencia sobre branco, reduz e grava um JPEG novo com GD.
 * A recodificacao remove EXIF/GPS e qualquer byte alheio (arquivo poliglota). O nome original nunca chega aqui.
 */
final class ReprocessImage
{
    public function handle(string $caminho): ProcessedImage
    {
        $tamanho = is_file($caminho) ? filesize($caminho) : false;
        if ($tamanho === false || $tamanho < 1) {
            $this->recusar('Não foi possível ler a foto. Escolha outro arquivo.');
        }
        if ($tamanho > AttachmentLimits::MAX_BYTES) {
            $this->recusar('A foto deve ter até '.AttachmentLimits::MAX_LABEL.'.');
        }

        $info = @getimagesize($caminho);
        $tipo = is_array($info) ? $info[2] : null;
        if (! in_array($tipo, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            $this->recusar('Envie uma foto em JPEG, PNG ou WebP.');
        }
        [$largura, $altura] = [(int) $info[0], (int) $info[1]];
        if ($largura < 1 || $altura < 1 || max($largura, $altura) > AttachmentLimits::MAX_SIDE || $largura * $altura > AttachmentLimits::MAX_PIXELS) {
            $this->recusar('A foto tem dimensões grandes demais. Reduza a imagem e tente de novo.');
        }

        // D-40: decodificar ate 108 MP com GD usa cerca de 550 MB; so este passo sobe o limite (o geral fica em 512M).
        if ($largura * $altura > 30000000) {
            ini_set('memory_limit', '1024M');
        }
        $origem = match ($tipo) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($caminho),
            IMAGETYPE_PNG => @imagecreatefrompng($caminho),
            default => @imagecreatefromwebp($caminho),
        };
        if (! $origem instanceof GdImage) {
            $this->recusar('Não foi possível ler a foto. Escolha outro arquivo.');
        }

        if ($tipo === IMAGETYPE_JPEG) {
            $origem = $this->orientar($origem, $this->orientacao($caminho));
        }
        $pronta = $this->preparar($origem);

        ob_start();
        $ok = imagejpeg($pronta, null, AttachmentLimits::JPEG_QUALITY);
        $bytes = (string) ob_get_clean();
        $final = [imagesx($pronta), imagesy($pronta)];
        unset($pronta, $origem);
        if (! $ok || $bytes === '') {
            $this->recusar('Não foi possível processar a foto. Tente outro arquivo.');
        }

        return new ProcessedImage($bytes, $final[0], $final[1], hash('sha256', $bytes));
    }

    /** Orientacao EXIF (1 a 8); 1 quando ausente ou sem a extensao exif. */
    private function orientacao(string $caminho): int
    {
        if (! function_exists('exif_read_data')) {
            return 1;
        }
        $exif = @exif_read_data($caminho, 'IFD0');
        $valor = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;

        return $valor >= 1 && $valor <= 8 ? $valor : 1;
    }

    private function orientar(GdImage $img, int $o): GdImage
    {
        if (in_array($o, [2, 4, 5, 7], true)) {
            imageflip($img, $o === 4 ? IMG_FLIP_VERTICAL : IMG_FLIP_HORIZONTAL);
        }
        $graus = match ($o) {
            3, 4 => 180,
            5, 6 => -90,
            7, 8 => 90,
            default => 0,
        };
        if ($graus === 0) {
            return $img;
        }
        $girada = imagerotate($img, $graus, (int) imagecolorallocate($img, 255, 255, 255));

        return $girada instanceof GdImage ? $girada : $img;
    }

    /** Reduz ao maior lado permitido e achata sobre fundo branco (JPEG nao tem transparencia). */
    private function preparar(GdImage $img): GdImage
    {
        $l = imagesx($img);
        $a = imagesy($img);
        $fator = min(1.0, AttachmentLimits::STORED_SIDE / max($l, $a));
        $nl = max(1, (int) floor($l * $fator));
        $na = max(1, (int) floor($a * $fator));

        $saida = imagecreatetruecolor($nl, $na);
        imagefill($saida, 0, 0, (int) imagecolorallocate($saida, 255, 255, 255));
        imagealphablending($saida, true);
        imagecopyresampled($saida, $img, 0, 0, 0, 0, $nl, $na, $l, $a);

        return $saida;
    }

    /** @return never */
    private function recusar(string $mensagem): void
    {
        throw ValidationException::withMessages(['photo' => $mensagem]);
    }
}

<?php

namespace Tests\Support;

use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Actions\UploadServiceOrderAttachment;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\ServiceOrders\Models\ServiceOrderAttachment;

/** Imagens sinteticas para os testes de anexo (lote 2.3): JPEG com EXIF, poliglota, PNG de bomba de pixels, etc. */
final class ImageFixture
{
    public const MARCADOR_GPS = 'GPS-LAT-3.7319-LON-38.5267';

    public static function jpeg(int $w = 40, int $h = 20): string
    {
        $img = imagecreatetruecolor($w, $h);
        imagefill($img, 0, 0, (int) imagecolorallocate($img, 200, 30, 30));
        imagefilledrectangle($img, 0, 0, intdiv($w, 2), intdiv($h, 2), (int) imagecolorallocate($img, 10, 10, 200));
        ob_start();
        imagejpeg($img, null, 90);

        return (string) ob_get_clean();
    }

    public static function png(int $w = 30, int $h = 30, bool $transparente = true): string
    {
        $img = imagecreatetruecolor($w, $h);
        imagealphablending($img, false);
        imagesavealpha($img, true);
        imagefill($img, 0, 0, (int) imagecolorallocatealpha($img, 0, 0, 0, $transparente ? 127 : 0));
        ob_start();
        imagepng($img);

        return (string) ob_get_clean();
    }

    /** JPEG com segmento APP1/EXIF: orientacao e uma descricao com marcador de GPS (deve sumir na recodificacao). */
    public static function jpegComExif(int $orientacao, int $w = 40, int $h = 20): string
    {
        $texto = self::MARCADOR_GPS."\0";
        // TIFF little-endian: IFD0 em 8, duas entradas (0x010E ASCII fora da linha, 0x0112 SHORT), dados em 38.
        $tiff = 'II*'."\0".pack('V', 8).pack('v', 2)
            .pack('vvVV', 0x010E, 2, strlen($texto), 38)
            .pack('vvVv', 0x0112, 3, 1, $orientacao)."\0\0"
            .pack('V', 0).$texto;
        $app1 = "Exif\0\0".$tiff;
        $jpeg = self::jpeg($w, $h);

        return substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($app1) + 2).$app1.substr($jpeg, 2);
    }

    /** JPEG valido com codigo e texto extra depois do fim da imagem. */
    public static function poliglota(): string
    {
        return self::jpeg().'<?php system($_GET["c"]); ?>SEGREDO-ANEXADO';
    }

    /** PNG minusculo cujo cabecalho declara largura x altura enormes (nada de pixels de verdade). */
    public static function bombaDePixels(int $w, int $h): string
    {
        $ihdr = pack('NN', $w, $h)."\x08\x02\x00\x00\x00";
        $chunk = fn (string $tipo, string $dados): string => pack('N', strlen($dados)).$tipo.$dados.pack('N', crc32($tipo.$dados));

        return "\x89PNG\r\n\x1a\n".$chunk('IHDR', $ihdr).$chunk('IEND', '');
    }

    public static function arquivo(string $bytes): string
    {
        $caminho = (string) tempnam(sys_get_temp_dir(), 'anx');
        file_put_contents($caminho, $bytes);

        return $caminho;
    }

    /** Envia pela Action real, dentro do contexto da loja da OS. */
    public static function enviar(User $ator, ServiceOrder $os, string $bytes): ServiceOrderAttachment
    {
        $caminho = self::arquivo($bytes);
        try {
            return RlsFixture::em($os->store_id, fn () => app(UploadServiceOrderAttachment::class)->handle($ator, $os->id, $caminho));
        } finally {
            @unlink($caminho);
        }
    }
}

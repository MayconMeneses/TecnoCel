<?php

namespace App\Console\Commands\Retention;

use App\Domain\ServiceOrders\Actions\UploadServiceOrderAttachment;
use App\Domain\ServiceOrders\Attachments\AttachmentCipher;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Criptografa as fotos das OS gravadas antes da decisao de 2026-11-29 (AttachmentCipher). So mexe em
 * stores/{loja}/os/{os}/*.jpg; logo e QR do Pix ficam fora. Arquivo ja criptografado e pulado, entao rodar de novo nao
 * muda nada. Com --dry-run so conta. Rodar depois de um backup.
 */
final class EncryptAttachmentsCommand extends Command
{
    protected $signature = 'attachments:encrypt {--dry-run : So conta as fotos ainda sem criptografia}';

    protected $description = 'Criptografa no disco as fotos das OS gravadas antes da criptografia.';

    public function handle(): int
    {
        $disco = Storage::disk(UploadServiceOrderAttachment::DISK);
        $simulacao = (bool) $this->option('dry-run');
        [$abertas, $ja] = [0, 0];
        foreach ($disco->allFiles('stores') as $arquivo) {
            if (preg_match('#^stores/\d+/os/\d+/[0-9a-f-]{36}\.jpg$#', $arquivo) !== 1) {
                continue;
            }
            $conteudo = (string) $disco->get($arquivo);
            if (AttachmentCipher::isSealed($conteudo)) {
                $ja++;

                continue;
            }
            $abertas++;
            if (! $simulacao) {
                $disco->put($arquivo, AttachmentCipher::seal($conteudo));
            }
        }
        $this->line(sprintf('%d foto(s) %s, %d ja estava(m) criptografada(s)%s', $abertas, $simulacao ? 'sem criptografia' : 'criptografada(s) agora', $ja, $simulacao ? ' (simulacao, nada mudou)' : ''));

        return self::SUCCESS;
    }
}

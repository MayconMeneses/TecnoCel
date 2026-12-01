<?php

namespace App\Domain\ServiceOrders\Attachments;

use Illuminate\Support\Facades\Crypt;

/**
 * Foto da OS criptografada no disco (decisao do dono, 2026-11-29): o arquivo guarda um cabecalho com versao seguido do
 * texto do Crypt do Laravel (AES-256 com MAC, chave da aplicacao). Arquivo antigo, gravado antes da mudanca, nao tem o
 * cabecalho e e lido como esta ate o comando attachments:encrypt converte-lo. Tamanho e sha256 da tabela continuam
 * sendo os da imagem original.
 */
final class AttachmentCipher
{
    public const HEADER = "TCENC1\n";

    public static function seal(string $bytes): string
    {
        return self::HEADER.Crypt::encryptString($bytes);
    }

    public static function isSealed(string $conteudo): bool
    {
        return str_starts_with($conteudo, self::HEADER);
    }

    /** Conteudo do disco -> bytes da imagem. Cifra adulterada ou chave errada lanca DecryptException. */
    public static function open(string $conteudo): string
    {
        return self::isSealed($conteudo) ? Crypt::decryptString(substr($conteudo, strlen(self::HEADER))) : $conteudo;
    }
}

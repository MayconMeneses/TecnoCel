<?php

namespace App\Domain\Finance\Pix;

use App\Support\Money\Money;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * "Pix copia e cola" estatico com o valor da venda (D-67), no padrao BR Code do Banco Central (Manual de Padroes para
 * Iniciacao do Pix e Manual do BR Code, consultados em 2026-11-28): 00 formato, 26 conta (GUI br.gov.bcb.pix + chave),
 * 52 categoria 0000, 53 moeda 986, 54 valor (opcional, com ponto), 58 BR, 59 nome (1 a 25), 60 cidade (1 a 15),
 * 62-05 txid ("***" quando nao ha) e 63 CRC16-CCITT (polinomio 0x1021, inicio 0xFFFF) sobre tudo, incluindo "6304".
 * QR estatico nao confirma o pagamento: o atendente confere no app do banco.
 */
final class PixBrCode
{
    public static function build(string $chave, string $nome, string $cidade, ?Money $valor = null, string $txid = '***'): string
    {
        $chave = trim($chave);
        if ($chave === '' || strlen($chave) > 77) {
            throw new InvalidArgumentException('Chave Pix vazia ou longa demais.');
        }
        $nome = self::texto($nome, 25);
        $cidade = self::texto($cidade, 15);
        if ($nome === '' || $cidade === '') {
            throw new InvalidArgumentException('Nome e cidade do recebedor sao obrigatorios.');
        }
        if (preg_match('/^(\*\*\*|[A-Za-z0-9]{1,25})$/', $txid) !== 1) {
            throw new InvalidArgumentException('Identificador da transacao invalido.');
        }
        $conta = self::campo('00', 'br.gov.bcb.pix').self::campo('01', $chave);
        $payload = self::campo('00', '01')
            .self::campo('26', $conta)
            .self::campo('52', '0000')
            .self::campo('53', '986')
            .($valor !== null && $valor->isPositive() ? self::campo('54', $valor->toDecimalString()) : '')
            .self::campo('58', 'BR')
            .self::campo('59', $nome)
            .self::campo('60', $cidade)
            .self::campo('62', self::campo('05', $txid))
            .'6304';

        return $payload.self::crc16($payload);
    }

    /** CRC16-CCITT (0x1021, inicio 0xFFFF), em 4 digitos hexadecimais maiusculos. */
    public static function crc16(string $dados): string
    {
        $crc = 0xFFFF;
        $tamanho = strlen($dados);
        for ($i = 0; $i < $tamanho; $i++) {
            $crc ^= ord($dados[$i]) << 8;
            for ($bit = 0; $bit < 8; $bit++) {
                $crc = ($crc & 0x8000) !== 0 ? (($crc << 1) ^ 0x1021) & 0xFFFF : ($crc << 1) & 0xFFFF;
            }
        }

        return sprintf('%04X', $crc);
    }

    private static function campo(string $id, string $valor): string
    {
        return $id.sprintf('%02d', strlen($valor)).$valor;
    }

    /** Sem acento (o BR Code usa caracteres simples), espacos colapsados e cortado no limite do campo. */
    private static function texto(string $valor, int $limite): string
    {
        $limpo = trim((string) preg_replace('/\s+/', ' ', Str::ascii($valor)));

        return rtrim(substr($limpo, 0, $limite));
    }
}

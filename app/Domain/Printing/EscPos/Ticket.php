<?php

namespace App\Domain\Printing\EscPos;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use Normalizer;

/** Bytes ESC/POS para papel de 58 mm (32 colunas, 384 pontos). Mesma logica conferida na folha de teste da impressora. */
final class Ticket
{
    public const COLUNAS = 32;

    private const PONTOS = 384;

    /** charset => [numero da tabela (ESC t), nome para o iconv] */
    private const TABELAS = ['cp860' => [3, 'CP860'], 'cp858' => [19, 'CP850'], 'plain' => [0, null]];

    private string $bytes;

    public function __construct(private readonly string $charset = 'plain', private readonly bool $nativeQr = false)
    {
        $this->bytes = "\x1b@\x1c.\x1bt".chr(self::TABELAS[$charset][0]);
    }

    public function line(string $texto = ''): self
    {
        foreach ($texto === '' ? [''] : self::wrap($texto) as $l) {
            $this->bytes .= $this->encode($l)."\n";
        }

        return $this;
    }

    public function pair(string $esquerda, string $direita): self
    {
        $espaco = self::COLUNAS - mb_strlen($esquerda) - mb_strlen($direita);

        return $espaco >= 1 ? $this->line($esquerda.str_repeat(' ', $espaco).$direita)
            : $this->line($esquerda)->line(str_repeat(' ', max(0, self::COLUNAS - mb_strlen($direita))).$direita);
    }

    public function rule(): self
    {
        return $this->line(str_repeat('-', self::COLUNAS));
    }

    public function center(): self
    {
        $this->bytes .= "\x1ba\x01";

        return $this;
    }

    public function left(): self
    {
        $this->bytes .= "\x1ba\x00";

        return $this;
    }

    /** Letra com o dobro da largura e da altura: 16 colunas por linha. */
    public function big(string $texto): self
    {
        $this->bytes .= "\x1bE\x01\x1d!\x11";
        foreach (self::wrap($texto, intdiv(self::COLUNAS, 2)) as $l) {
            $this->bytes .= $this->encode($l)."\n";
        }
        $this->bytes .= "\x1d!\x00\x1bE\x00";

        return $this;
    }

    public function bold(string $texto, ?string $direita = null): self
    {
        $this->bytes .= "\x1bE\x01";
        $direita === null ? $this->line($texto) : $this->pair($texto, $direita);
        $this->bytes .= "\x1bE\x00";

        return $this;
    }

    /** QR em correcao M (L no conteudo grande da contingencia), no maior modulo que cabe no papel. */
    public function qr(string $conteudo): self
    {
        $matriz = Encoder::encode($conteudo, strlen($conteudo) > 300 ? ErrorCorrectionLevel::L() : ErrorCorrectionLevel::M())->getMatrix();
        $modulos = $matriz->getWidth();
        $modulo = min(5, intdiv(self::PONTOS, $modulos + 8));
        if ($this->nativeQr && $modulo >= 5) {
            $n = strlen($conteudo) + 3;
            $this->bytes .= "\x1d(k\x04\x00\x31\x41\x32\x00\x1d(k\x03\x00\x31\x43".chr($modulo)."\x1d(k\x03\x00\x31\x45\x31\x1d(k".chr($n & 255).chr($n >> 8)."\x31\x50\x30".$conteudo."\x1d(k\x03\x00\x31\x51\x30\n";

            return $this;
        }
        $lado = $modulos * $modulo;
        $margem = intdiv(self::PONTOS - $lado, 2);
        $this->bytes .= "\x1dv0\x00".chr(intdiv(self::PONTOS, 8))."\x00".chr($lado & 255).chr($lado >> 8);
        for ($y = 0; $y < $modulos; $y++) {
            $pontos = str_repeat('0', $margem);
            for ($x = 0; $x < $modulos; $x++) {
                $pontos .= str_repeat($matriz->get($x, $y) === 1 ? '1' : '0', $modulo);
            }
            $linha = implode('', array_map(fn (string $b): string => chr((int) bindec($b)), str_split(str_pad($pontos, self::PONTOS, '0'), 8)));
            $this->bytes .= str_repeat($linha, $modulo);
        }
        $this->bytes .= "\n";

        return $this;
    }

    public function drawer(): self
    {
        $this->bytes .= "\x1bp\x00\x19\xfa";

        return $this;
    }

    public function finish(): string
    {
        return $this->bytes."\x1bd\x04";
    }

    /**
     * Quebra por palavra na largura do papel; linha que ja cabe sai como veio, com os espacos do alinhamento.
     *
     * @return list<string>
     */
    public static function wrap(string $texto, int $colunas = self::COLUNAS): array
    {
        $linhas = [];
        while (mb_strlen($texto) > $colunas) {
            $corte = mb_strrpos(mb_substr($texto, 0, $colunas + 1), ' ');
            $corte = $corte === false || $corte === 0 ? $colunas : $corte;
            $linhas[] = rtrim(mb_substr($texto, 0, $corte));
            $texto = ltrim(mb_substr($texto, $corte));
        }

        return [...$linhas, $texto];
    }

    /** Texto na tabela da impressora. Letra que a tabela nao tem sai sem acento; comando escondido em nome de produto e removido. */
    private function encode(string $texto): string
    {
        $texto = (string) preg_replace('/[\x00-\x1f\x7f]/u', '', $texto);
        $nome = self::TABELAS[$this->charset][1];
        $saida = '';
        foreach (mb_str_split($texto) as $c) {
            $b = strlen($c) === 1 ? $c : ($nome === null ? false : @iconv('UTF-8', $nome, $c));
            if ($b === false || strlen($b) !== 1) {
                $b = (string) preg_replace('/[^\x20-\x7e]/', '', (string) Normalizer::normalize(strtr($c, ['ª' => 'a', 'º' => 'o']), Normalizer::FORM_D));
                $b = $b === '' ? '?' : $b;
            }
            $saida .= $b;
        }

        return $saida;
    }
}

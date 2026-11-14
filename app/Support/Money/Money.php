<?php

namespace App\Support\Money;

/**
 * Dinheiro imutavel em centavos inteiros (D-20, T-01). Nenhum caminho usa ponto flutuante.
 * Intervalo valido: -PHP_INT_MAX a PHP_INT_MAX centavos; operacao fora dele lanca excecao.
 */
final readonly class Money
{
    /** Divisor dos pontos-base: 10000 = 100%. */
    private const BASIS = 10000;

    private function __construct(private int $cents)
    {
        if ($cents === PHP_INT_MIN) {
            throw InvalidMoneyException::overflow();
        }
    }

    public static function ofCents(int $cents): self
    {
        return new self($cents);
    }

    public static function zero(): self
    {
        return new self(0);
    }

    /** Le texto decimal do banco ("123.45", "-0.5", "10") sem passar por float. */
    public static function fromDecimalString(string $value): self
    {
        if (preg_match('/^(-)?(\d+)(?:\.(\d{1,2}))?$/D', $value, $m) !== 1) {
            throw new InvalidMoneyException('Valor decimal invalido.');
        }

        return self::fromParts($m[1] === '-', $m[2], $m[3] ?? '');
    }

    /** Reais (so digitos) e fracao (0 a 2 digitos), ja validados por quem chama. */
    public static function fromParts(bool $negative, string $reais, string $fraction): self
    {
        $digits = ltrim(ltrim($reais, '0').str_pad($fraction, 2, '0'), '0');
        if (strlen($digits) > 18) {
            throw InvalidMoneyException::overflow();
        }
        $cents = $digits === '' ? 0 : (int) $digits;

        return new self($negative ? -$cents : $cents);
    }

    public function cents(): int
    {
        return $this->cents;
    }

    public function add(self $other): self
    {
        if (($other->cents > 0 && $this->cents > PHP_INT_MAX - $other->cents)
            || ($other->cents < 0 && $this->cents < -PHP_INT_MAX - $other->cents)) {
            throw InvalidMoneyException::overflow();
        }

        return new self($this->cents + $other->cents);
    }

    public function subtract(self $other): self
    {
        return $this->add($other->negate());
    }

    public function multiply(int $factor): self
    {
        return new self(self::mul($this->cents, $factor));
    }

    /**
     * Percentual em pontos-base (10% = 1000), arredondado uma so vez, meio para cima
     * (0,5 centavo sobe; em negativos afasta-se do zero): (centavos * bp + 5000) / 10000.
     */
    public function percentage(int $basisPoints): self
    {
        $product = self::mul(abs($this->cents), abs($basisPoints));
        if ($product > PHP_INT_MAX - intdiv(self::BASIS, 2)) {
            throw InvalidMoneyException::overflow();
        }
        $rounded = intdiv($product + intdiv(self::BASIS, 2), self::BASIS);
        $negative = ($this->cents < 0) !== ($basisPoints < 0);

        return new self($negative ? -$rounded : $rounded);
    }

    /**
     * Divide em partes iguais; a soma das partes e sempre igual ao total.
     *
     * @return list<self>
     */
    public function split(int $parts): array
    {
        if ($parts < 1) {
            throw new InvalidMoneyException('Numero de partes deve ser positivo.');
        }

        return $this->allocate(array_fill(0, $parts, 1));
    }

    /**
     * Rateia por pesos inteiros nao negativos (soma > 0). Os centavos restantes vao, um a um,
     * para as primeiras posicoes com peso. A soma das partes e sempre igual ao total.
     *
     * @param  array<int, int>  $weights
     * @return list<self>
     */
    public function allocate(array $weights): array
    {
        $weights = array_values($weights);
        if ($weights === []) {
            throw new InvalidMoneyException('Rateio exige ao menos um peso.');
        }
        $sum = 0;
        foreach ($weights as $weight) {
            if ($weight < 0) {
                throw new InvalidMoneyException('Pesos de rateio nao podem ser negativos.');
            }
            if ($weight > PHP_INT_MAX - $sum) {
                throw InvalidMoneyException::overflow();
            }
            $sum += $weight;
        }
        if ($sum === 0) {
            throw new InvalidMoneyException('A soma dos pesos deve ser positiva.');
        }

        $total = abs($this->cents);
        $shares = [];
        $given = 0;
        foreach ($weights as $weight) {
            $share = intdiv(self::mul($total, $weight), $sum);
            $shares[] = $share;
            $given += $share;
        }
        $left = $total - $given;
        foreach ($weights as $i => $weight) {
            if ($left === 0) {
                break;
            }
            if ($weight > 0) {
                $shares[$i]++;
                $left--;
            }
        }

        return array_map(fn (int $s) => new self($this->cents < 0 ? -$s : $s), $shares);
    }

    public function negate(): self
    {
        return new self(-$this->cents);
    }

    public function abs(): self
    {
        return new self(abs($this->cents));
    }

    public function compareTo(self $other): int
    {
        return $this->cents <=> $other->cents;
    }

    public function equals(self $other): bool
    {
        return $this->cents === $other->cents;
    }

    public function greaterThan(self $other): bool
    {
        return $this->cents > $other->cents;
    }

    public function lessThan(self $other): bool
    {
        return $this->cents < $other->cents;
    }

    public function isZero(): bool
    {
        return $this->cents === 0;
    }

    public function isNegative(): bool
    {
        return $this->cents < 0;
    }

    public function isPositive(): bool
    {
        return $this->cents > 0;
    }

    /** Texto para NUMERIC(14,2): "123.45", "-0.05". */
    public function toDecimalString(): string
    {
        $abs = abs($this->cents);

        return ($this->cents < 0 ? '-' : '').intdiv($abs, 100).'.'.str_pad((string) ($abs % 100), 2, '0', STR_PAD_LEFT);
    }

    /** Formato pt-BR: "R$ 1.234,56" (negativo: "-R$ 1.234,56"). */
    public function format(): string
    {
        $abs = abs($this->cents);
        $reais = strrev(implode('.', str_split(strrev((string) intdiv($abs, 100)), 3)));

        return ($this->cents < 0 ? '-' : '').'R$ '.$reais.','.str_pad((string) ($abs % 100), 2, '0', STR_PAD_LEFT);
    }

    public function __toString(): string
    {
        return $this->format();
    }

    private static function mul(int $a, int $b): int
    {
        if ($a === 0 || $b === 0) {
            return 0;
        }
        if ($a === PHP_INT_MIN || $b === PHP_INT_MIN || abs($a) > intdiv(PHP_INT_MAX, abs($b))) {
            throw InvalidMoneyException::overflow();
        }

        return $a * $b;
    }
}

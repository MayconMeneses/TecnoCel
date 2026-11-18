<?php

namespace App\Domain\Quotes\Data;

use App\Domain\Quotes\Enums\QuoteItemKind;
use App\Support\Money\Money;
use App\Support\Money\MoneyParser;
use Illuminate\Validation\ValidationException;

/**
 * Conteudo editavel de um rascunho. Nasce so de fromInput, que valida texto da tela (itens, desconto, observacao)
 * e junta todos os erros. Totais nunca vem da tela: o servidor calcula (QuoteCalculator).
 */
final readonly class QuoteDraftData
{
    public const MAX_ITEMS = 50;

    public const MAX_UNIT_PRICE_CENTS = 10000000;

    /** @param  list<QuoteItemData>  $items */
    private function __construct(
        public array $items,
        public ?Money $discountFixed,
        public ?int $discountBasisPoints,
        public ?string $notes,
    ) {}

    /** @param  array<int|string, mixed>  $rows */
    public static function fromInput(array $rows, string $discountMode, string $discountValue, string $notes): self
    {
        $erros = [];
        $itens = [];
        if (count($rows) > self::MAX_ITEMS) {
            $erros['items'] = 'O orçamento aceita no máximo '.self::MAX_ITEMS.' itens.';
        }
        foreach (array_values($rows) as $i => $linha) {
            $item = is_array($linha) ? self::item($i, $linha, $erros) : null;
            if ($item !== null) {
                $itens[] = $item;
            }
        }
        [$fixo, $bp] = self::desconto($discountMode, $discountValue, $erros);
        $obs = trim($notes);
        if (mb_strlen($obs) > 1000) {
            $erros['notes'] = 'A observação pode ter no máximo 1000 caracteres.';
        }
        if ($erros !== []) {
            throw ValidationException::withMessages($erros);
        }

        return new self($itens, $fixo, $bp, $obs === '' ? null : $obs);
    }

    /**
     * @param  array<array-key, mixed>  $linha
     * @param  array<string, string>  $erros
     */
    private static function item(int $i, array $linha, array &$erros): ?QuoteItemData
    {
        $antes = count($erros);
        $tipo = QuoteItemKind::tryFrom(self::texto($linha['kind'] ?? ''));
        $desc = trim(self::texto($linha['description'] ?? ''));
        $qtdTexto = trim(self::texto($linha['quantity'] ?? ''));
        $preco = MoneyParser::tryParse(self::texto($linha['unitPrice'] ?? ''));
        if ($tipo === null) {
            $erros["items.$i.kind"] = 'Escolha serviço ou peça.';
        }
        if (mb_strlen($desc) < 2 || mb_strlen($desc) > 200) {
            $erros["items.$i.description"] = 'Descreva o item com 2 a 200 caracteres.';
        }
        if (preg_match('/^\d{1,4}$/', $qtdTexto) !== 1 || (int) $qtdTexto < 1 || (int) $qtdTexto > 1000) {
            $erros["items.$i.quantity"] = 'A quantidade deve ser um número inteiro de 1 a 1000.';
        }
        if ($preco === null || $preco->isNegative() || $preco->cents() > self::MAX_UNIT_PRICE_CENTS) {
            $erros["items.$i.unitPrice"] = 'Informe o preço unitário de R$ 0,00 a R$ 100.000,00 (ex.: 150,00).';
        }

        return count($erros) > $antes || $tipo === null || $preco === null
            ? null
            : new QuoteItemData($tipo, $desc, (int) $qtdTexto, $preco);
    }

    /**
     * @param  array<string, string>  $erros
     * @return array{0: ?Money, 1: ?int}
     */
    private static function desconto(string $modo, string $valor, array &$erros): array
    {
        $valor = trim($valor);
        if ($modo === 'none' || ($modo !== 'fixed' && $modo !== 'percent')) {
            return [null, null];
        }
        if ($modo === 'fixed') {
            $m = MoneyParser::tryParse($valor);
            if ($m === null || $m->isNegative()) {
                $erros['discountValue'] = 'Informe o desconto em reais (ex.: 20,00).';

                return [null, null];
            }

            return [$m, null];
        }
        if (preg_match('/^(\d{1,3})(?:[.,](\d{1,2}))?$/', $valor, $m) !== 1 || ((int) $m[1] * 100 + (int) str_pad($m[2] ?? '', 2, '0')) > 10000) {
            $erros['discountValue'] = 'Informe o desconto em percentual de 0 a 100 (ex.: 10 ou 7,5).';

            return [null, null];
        }

        return [null, (int) $m[1] * 100 + (int) str_pad($m[2] ?? '', 2, '0')];
    }

    private static function texto(mixed $v): string
    {
        return is_string($v) || is_int($v) ? (string) $v : '';
    }
}

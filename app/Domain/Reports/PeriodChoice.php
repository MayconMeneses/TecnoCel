<?php

namespace App\Domain\Reports;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * Periodo escolhido na tela ou no link de exportacao (REQ-029): mensal, anual ou por intervalo de dias. Recebe texto do
 * usuario e so devolve um Period valido; o que nao for valido vira InvalidArgumentException com mensagem para a tela.
 */
final readonly class PeriodChoice
{
    public const KINDS = ['mes', 'ano', 'periodo'];

    private function __construct(public string $kind, public Period $period, public string $firstDay, public string $lastDay) {}

    /** @param  array<string, mixed>  $entrada  chaves tipo, ano, mes, de, ate */
    public static function parse(array $entrada): self
    {
        $tipo = self::texto($entrada, 'tipo');
        if ($tipo === 'periodo') {
            return self::de('periodo', Period::days(self::texto($entrada, 'de'), self::texto($entrada, 'ate')));
        }
        $ano = self::inteiro($entrada, 'ano', 2000, 2999, 'Informe um ano entre 2000 e 2999.');
        if ($tipo === 'ano') {
            return self::de('ano', Period::year($ano));
        }
        if ($tipo === 'mes') {
            return self::de('mes', Period::month($ano, self::inteiro($entrada, 'mes', 1, 12, 'Escolha um mês de 1 a 12.')));
        }

        throw new InvalidArgumentException('Escolha o tipo de relatório: mensal, anual ou por período.');
    }

    /** Mes corrente no fuso da loja (tela aberta sem escolha). */
    public static function currentMonth(): self
    {
        $agora = CarbonImmutable::now(Period::TIMEZONE);

        return self::de('mes', Period::month($agora->year, $agora->month));
    }

    /** Titulo do periodo em pt-BR: "Novembro de 2026", "Ano de 2026", "10/11/2026 a 20/11/2026". */
    public function label(): string
    {
        $meses = ['Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'];

        return match ($this->kind) {
            'mes' => $meses[$this->period->start->month - 1].' de '.$this->period->start->year,
            'ano' => 'Ano de '.$this->period->start->year,
            default => $this->period->start->format('d/m/Y').' a '.$this->period->end->subDay()->format('d/m/Y'),
        };
    }

    /** @return array<string, string> parametros do link de exportacao */
    public function query(): array
    {
        return match ($this->kind) {
            'mes' => ['tipo' => 'mes', 'ano' => (string) $this->period->start->year, 'mes' => (string) $this->period->start->month],
            'ano' => ['tipo' => 'ano', 'ano' => (string) $this->period->start->year],
            default => ['tipo' => 'periodo', 'de' => $this->firstDay, 'ate' => $this->lastDay],
        };
    }

    private static function de(string $tipo, Period $p): self
    {
        return new self($tipo, $p, $p->start->format('Y-m-d'), $p->end->subDay()->format('Y-m-d'));
    }

    /** @param  array<string, mixed>  $entrada */
    private static function texto(array $entrada, string $chave): string
    {
        $v = $entrada[$chave] ?? '';

        return is_scalar($v) ? trim((string) $v) : '';
    }

    /** @param  array<string, mixed>  $entrada */
    private static function inteiro(array $entrada, string $chave, int $min, int $max, string $erro): int
    {
        $v = self::texto($entrada, $chave);
        if (preg_match('/^\d{1,4}$/', $v) !== 1 || (int) $v < $min || (int) $v > $max) {
            throw new InvalidArgumentException($erro);
        }

        return (int) $v;
    }
}

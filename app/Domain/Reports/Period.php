<?php

namespace App\Domain\Reports;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * Periodo de relatorio (D-29, REPORTS_CATALOG secao 1): dias do fuso da loja (America/Fortaleza na v1, T-11) viram o
 * intervalo UTC [inicio, fim). Mes, ano ou intervalo de dias, com o ultimo dia incluido.
 */
final readonly class Period
{
    public const TIMEZONE = 'America/Fortaleza';

    private function __construct(public CarbonImmutable $start, public CarbonImmutable $end) {}

    public static function month(int $ano, int $mes): self
    {
        $inicio = CarbonImmutable::create($ano, $mes, 1, 0, 0, 0, self::TIMEZONE);

        return new self($inicio, $inicio->addMonth());
    }

    public static function year(int $ano): self
    {
        $inicio = CarbonImmutable::create($ano, 1, 1, 0, 0, 0, self::TIMEZONE);

        return new self($inicio, $inicio->addYear());
    }

    /** Dias "AAAA-MM-DD" do fuso da loja, os dois incluidos. */
    public static function days(string $primeiro, string $ultimo): self
    {
        $formato = '/^\d{4}-\d{2}-\d{2}$/';
        $de = preg_match($formato, $primeiro) === 1 ? CarbonImmutable::createFromFormat('!Y-m-d', $primeiro, self::TIMEZONE) : null;
        $ate = preg_match($formato, $ultimo) === 1 ? CarbonImmutable::createFromFormat('!Y-m-d', $ultimo, self::TIMEZONE) : null;
        if (! $de instanceof CarbonImmutable || ! $ate instanceof CarbonImmutable || $de->format('Y-m-d') !== $primeiro || $ate->format('Y-m-d') !== $ultimo || $ate->lessThan($de)) {
            throw new InvalidArgumentException('Período inválido: informe o primeiro e o último dia, nessa ordem.');
        }

        return new self($de, $ate->addDay());
    }

    /** Inicio em UTC com deslocamento explicito (o banco nao depende do TimeZone da sessao). */
    public function from(): string
    {
        return $this->start->utc()->format('Y-m-d H:i:sP');
    }

    /** Fim (exclusivo) em UTC com deslocamento explicito. */
    public function until(): string
    {
        return $this->end->utc()->format('Y-m-d H:i:sP');
    }
}

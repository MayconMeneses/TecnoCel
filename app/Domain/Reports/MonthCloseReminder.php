<?php

namespace App\Domain\Reports;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Lembrete de fechamento do mes (D-68): a partir do dia 1, quem ve relatorios ve no painel o convite para conferir o
 * mes que acabou, ate fechar no "x". Fechar vale so para a pessoa e so para aquele mes; no mes seguinte volta.
 * Leitura e gravacao ficam aqui, na camada Reports, com store_id da sessao (RLS na tabela).
 */
final class MonthCloseReminder
{
    /** @return array{mes: string, ano: int, numero: int}|null o mes a conferir, ou null se nao ha lembrete */
    public static function for(User $ator, ?CarbonImmutable $agora = null): ?array
    {
        if (! $ator->hasPermission(Permission::ReportView)) {
            return null;
        }
        $hoje = ($agora ?? CarbonImmutable::now(Period::TIMEZONE))->setTimezone(Period::TIMEZONE);
        if (DB::table('month_close_dismissals')->where('store_id', $ator->store_id)->where('user_id', $ator->id)->where('month', $hoje->startOfMonth()->toDateString())->exists()) {
            return null;
        }
        $anterior = $hoje->startOfMonth()->subMonth();

        return ['mes' => PeriodChoice::parse(['tipo' => 'mes', 'ano' => (string) $anterior->year, 'mes' => (string) $anterior->month])->label(), 'ano' => $anterior->year, 'numero' => $anterior->month];
    }

    /** O "x": esconde o lembrete do mes atual para esta pessoa. Repetir nao faz nada. */
    public static function dismiss(User $ator, ?CarbonImmutable $agora = null): void
    {
        $hoje = ($agora ?? CarbonImmutable::now(Period::TIMEZONE))->setTimezone(Period::TIMEZONE);
        DB::table('month_close_dismissals')->insertOrIgnore([
            'store_id' => $ator->store_id,
            'user_id' => $ator->id,
            'month' => $hoje->startOfMonth()->toDateString(),
        ]);
    }
}

<?php

namespace App\Domain\Reports;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Support\Money\Money;
use Illuminate\Support\Facades\DB;

/**
 * Aviso do fiado no painel (D-72): para quem ve relatorios (o proprietario), cada fiado com 30 dias ou mais sem quitar
 * aparece com o link para a aba Fiado; o "x" fecha so ate o proximo aviso, que volta a cada 15 dias enquanto houver
 * saldo. O ciclo e calculado no servidor (30 dias = ciclo 0, 45 = 1, ...). Sem e-mail (fora do escopo) nem WhatsApp (D-09).
 */
final class CreditReminder
{
    public const FIRST_DAYS = 30;

    public const EVERY_DAYS = 15;

    /** @return list<array{key: string, customer: string, customerId: string, what: string, balance: Money, days: int, overdue: bool}> */
    public static function for(User $ator): array
    {
        if (! $ator->hasPermission(Permission::ReportView)) {
            return [];
        }
        $vencidos = array_filter(app(CreditLedger::class)->open(), fn (array $i): bool => $i['days'] >= self::FIRST_DAYS);
        $fechados = DB::table('debt_reminder_dismissals')->where('store_id', $ator->store_id)->where('user_id', $ator->id)
            ->get(['debt_key', 'cycle'])->map(fn (object $l): string => $l->debt_key.'#'.$l->cycle)->all();
        $saida = [];
        foreach ($vencidos as $i) {
            if (! in_array($i['key'].'#'.self::cycle($i['days']), $fechados, true)) {
                $saida[] = ['key' => $i['key'], 'customer' => $i['customer'], 'customerId' => $i['customerId'], 'what' => $i['what'],
                    'balance' => $i['balance'], 'days' => $i['days'], 'overdue' => $i['overdue']];
            }
        }

        return $saida;
    }

    /** O "x" de um aviso: vale para o ciclo atual daquele fiado. Chave que nao esta em aberto nao grava nada. */
    public static function dismiss(User $ator, string $chave): void
    {
        foreach (app(CreditLedger::class)->open() as $i) {
            if ($i['key'] === $chave && $i['days'] >= self::FIRST_DAYS) {
                DB::table('debt_reminder_dismissals')->insertOrIgnore([
                    'store_id' => $ator->store_id, 'user_id' => $ator->id, 'debt_key' => $chave, 'cycle' => self::cycle($i['days']),
                ]);

                return;
            }
        }
    }

    public static function cycle(int $dias): int
    {
        return intdiv(max(0, $dias - self::FIRST_DAYS), self::EVERY_DAYS);
    }
}

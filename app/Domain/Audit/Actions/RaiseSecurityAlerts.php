<?php

namespace App\Domain\Audit\Actions;

use App\Domain\Audit\Enums\SecurityEventSeverity;
use App\Domain\Audit\Enums\SecurityEventType;
use App\Domain\Audit\Models\SecurityEvent;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Alertas de seguranca de UMA loja (lote 6.3, SEC-027). Conta os eventos de security_events da loja na janela
 * deslizante de config/security_alerts.php e grava um security_alert_raised por regra e por alvo quando o limite e
 * atingido; dentro da mesma janela o alerta nao se repete. Chamar dentro do contexto da loja (StoreJobMiddleware):
 * a RLS so mostra eventos dela. O contexto do alerta leva a regra, a contagem, a janela e o id do usuario-alvo.
 *
 * @phpstan-type Regra array{types: list<string>, per: string, threshold: int, severity: string}
 */
final class RaiseSecurityAlerts
{
    public function __construct(private readonly RecordSecurityEvent $record) {}

    /** @return list<array{rule: string, subject_user_id: ?int, count: int}> alertas gravados nesta execucao */
    public function handle(int $storeId, CarbonImmutable $agora): array
    {
        $janela = max(1, (int) config('security_alerts.window_minutes', 15));
        /** @var array<string, Regra> $regras */
        $regras = (array) config('security_alerts.rules', []);
        // Com o deslocamento, como RecordSecurityEvent grava: sem ele a hora iria sem fuso e a janela andaria horas.
        $desde = $agora->subMinutes($janela)->format('Y-m-d H:i:sP');
        $ate = $agora->format('Y-m-d H:i:sP');
        $tipos = array_values(array_unique(array_merge(...array_values(array_map(fn (array $r): array => $r['types'], $regras)))));
        if ($tipos === []) {
            return [];
        }

        $eventos = SecurityEvent::query()->where('store_id', $storeId)->whereIn('type', $tipos)
            ->where('occurred_at', '>=', $desde)->where('occurred_at', '<=', $ate)->get(['type', 'user_id']);
        $jaAvisados = SecurityEvent::query()->where('store_id', $storeId)->where('type', SecurityEventType::SecurityAlertRaised->value)
            ->where('occurred_at', '>=', $desde)->where('occurred_at', '<=', $ate)->get(['context'])
            ->map(fn (SecurityEvent $e): string => self::chave((string) ($e->context['rule'] ?? ''), $e->context['subject_user_id'] ?? null))
            ->all();

        $gravados = [];
        foreach ($regras as $nome => $regra) {
            $daRegra = $eventos->filter(fn (SecurityEvent $e): bool => in_array($e->type, $regra['types'], true));
            $grupos = $regra['per'] === 'usuario'
                ? $daRegra->filter(fn (SecurityEvent $e): bool => $e->user_id !== null)->groupBy(fn (SecurityEvent $e): int => (int) $e->user_id)
                : collect(['loja' => $daRegra]);
            foreach ($grupos as $alvo => $lista) {
                $usuario = $regra['per'] === 'usuario' ? (int) $alvo : null;
                if ($lista->count() < $regra['threshold'] || in_array(self::chave($nome, $usuario), $jaAvisados, true)) {
                    continue;
                }
                $this->record->handle(DB::connection(), SecurityEventType::SecurityAlertRaised, $storeId, [
                    'rule' => $nome, 'count' => $lista->count(), 'window_minutes' => $janela, 'subject_user_id' => $usuario,
                ], SecurityEventSeverity::from($regra['severity']));
                $gravados[] = ['rule' => $nome, 'subject_user_id' => $usuario, 'count' => $lista->count()];
            }
        }

        return $gravados;
    }

    private static function chave(string $regra, mixed $usuario): string
    {
        return $regra.'|'.(is_numeric($usuario) ? (int) $usuario : '');
    }
}

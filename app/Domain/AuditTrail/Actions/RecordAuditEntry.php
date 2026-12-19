<?php

namespace App\Domain\AuditTrail\Actions;

use App\Domain\AuditTrail\Enums\AuditAction;
use App\Domain\Identity\Models\User;
use App\Domain\SupportMode\SupportAccess;
use App\Support\Money\Money;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Unico gravador de audit_entries (D-55). Chamado dentro da transacao da Action que altera o registro: se a gravacao
 * falhar, a alteracao tambem nao vale. Quem decide o que entra e a AuditAction: valor de antes e depois so dos campos
 * sem dado pessoal; dos outros, so o nome do campo que mudou. Campo fora das listas e ignorado. Sem mudanca, nada e gravado.
 */
final class RecordAuditEntry
{
    /**
     * @param  array<string, mixed>  $antes  valores antes da alteracao (vazio no cadastro)
     * @param  array<string, mixed>  $depois  valores depois da alteracao
     */
    public function handle(User $ator, AuditAction $acao, ?int $subjectId, ?string $subjectPublicId, ?string $rotulo, array $antes, array $depois): void
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('RecordAuditEntry precisa de transacao.');
        }
        $mudancas = [];
        foreach ($acao->valueFields() as $campo) {
            [$de, $para] = [self::texto($antes[$campo] ?? null), self::texto($depois[$campo] ?? null)];
            if ($de !== $para) {
                $mudancas[$campo] = ['de' => $de, 'para' => $para];
            }
        }
        $nomes = array_values(array_filter($acao->nameOnlyFields(), fn (string $c): bool => self::texto($antes[$c] ?? null) !== self::texto($depois[$c] ?? null)));
        if ($nomes !== []) {
            $mudancas['campos'] = $nomes;
        }
        if ($mudancas === [] && ! in_array($acao, [AuditAction::CustomerCreated, AuditAction::CustomerDeleted, AuditAction::CustomerAnonymized, AuditAction::RecurringExpenseCreated, AuditAction::RecurringExpenseAdjusted, AuditAction::SupportStarted], true)) {
            return;
        }

        DB::table('audit_entries')->insert([
            'store_id' => $ator->store_id,
            'user_id' => $ator->id,
            'action' => $acao->value,
            'subject_type' => $acao->subjectType(),
            'subject_id' => $subjectId,
            'subject_public_id' => $subjectPublicId,
            'subject_label' => $rotulo === null ? null : mb_substr($rotulo, 0, 200),
            'changes' => json_encode((object) $mudancas, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'occurred_at' => now()->format('Y-m-d H:i:sP'),
            // Alteracao feita pelo usuario Suporte: liga a sessao, de onde vem o e-mail de quem fez (D-81).
            'support_session_id' => $ator->isSupport() ? app(SupportAccess::class)->sessionId() : null,
        ]);
    }

    private static function texto(mixed $valor): ?string
    {
        return match (true) {
            $valor === null, $valor === '' => null,
            $valor instanceof Money => $valor->format(),
            $valor instanceof DateTimeInterface => $valor->format('Y-m-d H:i'),
            is_scalar($valor) => mb_substr((string) $valor, 0, 120),
            default => null,
        };
    }
}

<?php

namespace App\Domain\Finance\Card\Actions;

use App\Domain\AuditTrail\Actions\RecordAuditEntry;
use App\Domain\AuditTrail\Enums\AuditAction;
use App\Domain\Finance\Card\Models\CardMachine;
use App\Domain\Finance\Card\RateText;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\RecentPasswordConfirmation;
use App\Domain\Identity\RecentPasswordRequiredException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Cadastra ou altera uma maquininha da loja (D-67): apelido, empresa, modelo, taxa do debito e de cada parcela do
 * credito. Gravar conta como revisao das taxas (rates_reviewed_at). Quem gerencia a loja, com senha recente; fica na
 * auditoria. A maquininha nao e apagada: desativar tira das vendas e mantem o historico.
 */
final class SaveCardMachine
{
    public function __construct(private readonly RecordAuditEntry $auditoria) {}

    /** @param  array<int, string>  $credito  taxa de 1x a 12x, na ordem ("" = parcela nao oferecida) */
    public function handle(User $ator, ?string $publicId, string $apelido, string $empresa, string $modelo, string $debito, array $credito, bool $ativa): CardMachine
    {
        if (! $ator->hasPermission(Permission::StoreSettingsManage)) {
            throw new AuthorizationException('Sem permissão para alterar as maquininhas.');
        }
        if (! RecentPasswordConfirmation::isFresh()) {
            throw RecentPasswordRequiredException::make();
        }
        $erros = [];
        $texto = fn (string $v): string => trim((string) preg_replace('/\s+/u', ' ', $v));
        [$apelido, $empresa, $modelo] = [$texto($apelido), $texto($empresa), $texto($modelo)];
        if (mb_strlen($apelido) < 2 || mb_strlen($apelido) > 60) {
            $erros['nickname'] = 'Dê um nome à maquininha (2 a 60 caracteres), ex.: Ton do balcão.';
        }
        if (mb_strlen($empresa) < 2 || mb_strlen($empresa) > 60) {
            $erros['provider'] = 'Informe a empresa da maquininha (ex.: Ton, Stone, PagBank).';
        }
        if (mb_strlen($modelo) > 60) {
            $erros['model'] = 'O modelo aceita até 60 caracteres.';
        }
        $taxaDebito = RateText::toBasisPoints($debito);
        if ($taxaDebito === false) {
            $erros['debit'] = 'Taxa do débito de 0 a 49,99 (ex.: 1,99).';
        }
        $taxas = [];
        for ($n = 1; $n <= 12; $n++) {
            $taxa = RateText::toBasisPoints($credito[$n] ?? '');
            if ($taxa === false) {
                $erros["credit.$n"] = 'Taxa de 0 a 49,99 (ex.: 5,09).';
            }
            $taxas[] = $taxa === false ? null : $taxa;
        }
        if ($taxas[0] === null && ! isset($erros['credit.1'])) {
            $erros['credit.1'] = 'Informe ao menos a taxa do crédito à vista (1x).';
        }
        if ($erros !== []) {
            throw ValidationException::withMessages($erros);
        }

        return DB::transaction(function () use ($ator, $publicId, $apelido, $empresa, $modelo, $taxaDebito, $taxas, $ativa): CardMachine {
            $m = $publicId === null ? new CardMachine : CardMachine::query()->where('public_id', $publicId)->lockForUpdate()->firstOrFail();
            $repetido = CardMachine::query()->get(['id', 'nickname'])->contains(fn (CardMachine $o): bool => $o->id !== $m->id && mb_strtolower($o->nickname) === mb_strtolower($apelido));
            if ($repetido) {
                throw ValidationException::withMessages(['nickname' => 'Já existe uma maquininha com esse nome.']);
            }
            $antes = $m->exists ? self::retrato($m) : [];
            $m->forceFill([
                'public_id' => $m->public_id ?? (string) Str::uuid(),
                'nickname' => $apelido, 'provider' => $empresa, 'model' => $modelo === '' ? null : $modelo,
                'debit_rate_bp' => $taxaDebito, 'credit_rates' => $taxas, 'active' => $ativa,
                'rates_reviewed_at' => now(), 'updated_by_user_id' => $ator->id, 'updated_at' => now(),
            ])->save();
            $this->auditoria->handle($ator, AuditAction::CardMachineSaved, null, $m->public_id, $m->nickname, $antes, self::retrato($m));

            return $m;
        });
    }

    /** @return array<string, string|bool|null> */
    private static function retrato(CardMachine $m): array
    {
        $credito = [];
        foreach ($m->credit_rates as $i => $taxa) {
            if (is_int($taxa)) {
                $credito[] = ($i + 1).'x '.RateText::format($taxa).'%';
            }
        }

        return ['nickname' => $m->nickname, 'provider' => $m->provider, 'model' => $m->model, 'debit' => RateText::format($m->debit_rate_bp), 'credit' => implode('; ', $credito), 'active' => $m->active];
    }
}

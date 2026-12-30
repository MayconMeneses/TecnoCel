<?php

namespace App\Domain\AuditTrail\Actions;

use App\Domain\Audit\Models\SecurityEvent;
use App\Domain\AuditTrail\AuditLabels;
use App\Domain\AuditTrail\Enums\AuditAction;
use App\Domain\AuditTrail\Models\AuditEntry;
use App\Domain\Credit\Models\CustomerDebtReceipt;
use App\Domain\Credit\Models\CustomerDebtReceiptReversal;
use App\Domain\Credit\Models\CustomerDebtWriteoff;
use App\Domain\Finance\Models\Payment;
use App\Domain\Finance\Models\StoreExpense;
use App\Domain\Finance\Models\StoreSale;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Enums\ServiceOrderTransition;
use App\Domain\ServiceOrders\Models\ServiceOrderEvent;
use App\Domain\Stock\Models\StockMovement;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator as Paginator;

/**
 * Leitura da tela Auditoria (D-55), so para quem tem security_event.view (administrador). Uma fonte por vez, sempre
 * paginada e no periodo pedido, no fuso da loja; filtro opcional por usuario. Cada linha vira o mesmo formato:
 * quando, quem, o que e o detalhe. Eventos da plataforma (sem loja) nunca aparecem.
 *
 * @phpstan-type Linha array{when: CarbonImmutable, who: string, what: string, detail: string, link: ?string}
 */
final class ListAuditTrail
{
    public const POR_PAGINA = 25;

    public const FONTES = ['alteracoes', 'acessos', 'ordens', 'pagamentos', 'fiado', 'fiado-estornos', 'fiado-abatimentos', 'vendas', 'despesas', 'estoque'];

    private string $inicio = '';

    private string $fim = '';

    private ?int $usuario = null;

    private int $numero = 1;

    /** @return Paginator<int, Linha> */
    public function handle(User $ator, string $fonte, CarbonImmutable $de, CarbonImmutable $ate, ?int $usuario, int $pagina): Paginator
    {
        if (! $ator->hasPermission(Permission::SecurityEventView)) {
            throw new AuthorizationException('Sem permissão para ver a auditoria.');
        }
        $this->inicio = $de->startOfDay()->utc()->format('Y-m-d H:i:sP');
        $this->fim = $ate->endOfDay()->utc()->format('Y-m-d H:i:sP');
        $this->usuario = $usuario;
        $this->numero = $pagina;

        return match (in_array($fonte, self::FONTES, true) ? $fonte : 'alteracoes') {
            'acessos' => $this->acessos($ator),
            'ordens' => $this->ordens(),
            'pagamentos' => $this->pagina(Payment::query()->with('recordedBy'), 'occurred_at', 'recorded_by_user_id',
                fn (Payment $p): array => $this->linha($p->occurred_at, $p->recordedBy?->name, $p->type->label().' de '.$p->amount->format(), $p->method->label().($p->reason ? ' · Motivo: '.$p->reason : ''), null)),
            'fiado', 'fiado-estornos', 'fiado-abatimentos' => $this->fiado($fonte),
            'vendas' => $this->pagina(StoreSale::query()->with('recordedBy'), 'sold_at', 'recorded_by_user_id',
                fn (StoreSale $v): array => $this->linha($v->sold_at, $v->recordedBy?->name, 'Venda: '.$v->quantity.' × '.$v->description, $v->amount->format().($v->discount_amount->isPositive() ? ' · desconto de '.$v->discount_amount->format() : '').($v->voided_at ? ' · anulada: '.$v->voided_reason : ''), null)),
            'despesas' => $this->pagina(StoreExpense::query()->with('recordedBy'), 'spent_at', 'recorded_by_user_id',
                fn (StoreExpense $e): array => $this->linha($e->spent_at, $e->recordedBy?->name, 'Despesa: '.$e->description, $e->amount->format().($e->voided_at ? ' · anulada: '.$e->voided_reason : ''), null)),
            'estoque' => $this->pagina(StockMovement::query()->with(['recordedBy', 'supportSession', 'item']), 'occurred_at', 'recorded_by_user_id',
                fn (StockMovement $m): array => $this->linha($m->occurred_at, $m->authorName(), $m->type->label().': '.($m->quantity_delta > 0 ? '+' : '').$m->quantity_delta.' · '.$m->item?->name, $m->reason ? 'Motivo: '.$m->reason : '', $m->item ? route('estoque.show', ['item' => $m->item->public_id]) : null)),
            default => $this->pagina(AuditEntry::query()->with(['user', 'supportSession']), 'occurred_at', 'user_id',
                fn (AuditEntry $a): array => $this->linha($a->occurred_at, $a->authorName(), $a->action->label().($a->subject_label ? ': '.$a->subject_label : ''), $this->mudancas($a->changes), $this->linkDoAlterado($a))),
        };
    }

    /**
     * Periodo, usuario, ordem (mais novo primeiro) e pagina; cada linha convertida por $converter.
     *
     * @template T of Model
     *
     * @param  Builder<T>  $q
     * @param  callable(T): Linha  $converter
     * @return Paginator<int, Linha>
     */
    private function pagina(Builder $q, string $coluna, ?string $quem, callable $converter): Paginator
    {
        $p = $q->where($coluna, '>=', $this->inicio)->where($coluna, '<=', $this->fim)
            ->when($this->usuario !== null && $quem !== null, fn ($w) => $w->where((string) $quem, $this->usuario))
            ->orderByDesc($coluna)->orderByDesc('id')
            ->paginate(self::POR_PAGINA, ['*'], 'pagina', $this->numero);

        return new Paginator(array_map($converter, $p->items()), $p->total(), $p->perPage(), $p->currentPage());
    }

    /**
     * Eventos de seguranca da loja (os da plataforma, sem loja, ficam de fora). Os nomes de quem fez vem so para os
     * usuarios da pagina: o dominio Audit, que a plataforma usa, nao conhece usuario (D-07).
     *
     * @return Paginator<int, Linha>
     */
    private function acessos(User $ator): Paginator
    {
        $q = SecurityEvent::query()->where('store_id', $ator->store_id);
        $p = $q->where('occurred_at', '>=', $this->inicio)->where('occurred_at', '<=', $this->fim)
            ->when($this->usuario !== null, fn ($w) => $w->where('user_id', $this->usuario))
            ->orderByDesc('occurred_at')->orderByDesc('id')->paginate(self::POR_PAGINA, ['*'], 'pagina', $this->numero);
        $nomes = User::query()->whereIn('id', collect($p->items())->pluck('user_id')->filter()->unique()->all())->pluck('name', 'id');

        return new Paginator(array_map(fn (SecurityEvent $e): array => $this->linha($e->occurred_at, $e->user_id === null ? null : $nomes->get($e->user_id), AuditLabels::security($e->type), '', null), $p->items()),
            $p->total(), $p->perPage(), $p->currentPage());
    }

    /** @return Paginator<int, Linha> fiado recebido, estornado (D-78) ou abatido (D-72), sem o nome do cliente */
    private function fiado(string $fonte): Paginator
    {
        return match ($fonte) {
            'fiado' => $this->pagina(CustomerDebtReceipt::query()->with('recordedBy'), 'occurred_at', 'recorded_by_user_id',
                fn (CustomerDebtReceipt $r): array => $this->linha($r->occurred_at, $r->recordedBy?->name, 'Fiado recebido: '.$r->amount->format(), $r->method->label(), null)),
            'fiado-estornos' => $this->pagina(CustomerDebtReceiptReversal::query()->with(['recordedBy', 'receipt']), 'created_at', 'recorded_by_user_id',
                fn (CustomerDebtReceiptReversal $e): array => $this->linha($e->created_at, $e->recordedBy?->name, 'Fiado estornado: '.$e->receipt->amount->format(), $e->receipt->method->label().' · Motivo: '.$e->reason, null)),
            default => $this->pagina(CustomerDebtWriteoff::query()->with('recordedBy'), 'created_at', 'recorded_by_user_id',
                fn (CustomerDebtWriteoff $a): array => $this->linha($a->created_at, $a->recordedBy?->name, 'Fiado abatido: '.$a->amount->format(), 'Motivo: '.$a->reason, null)),
        };
    }

    /** @return Paginator<int, Linha> */
    private function ordens(): Paginator
    {
        return $this->pagina(ServiceOrderEvent::query()->with(['actor', 'serviceOrder']), 'occurred_at', 'actor_user_id', function (ServiceOrderEvent $e): array {
            $os = $e->serviceOrder;
            $oQue = ServiceOrderTransition::tryFrom((string) $e->action)?->label() ?? AuditLabels::serviceOrder($e->type->value);
            $etapa = $e->from_status && $e->to_status ? $e->from_status->label().' → '.$e->to_status->label() : '';

            return $this->linha($e->occurred_at, $e->actor?->name, ($os ? $os->protocol().': ' : '').$oQue, trim($etapa.($e->reason ? ' · Motivo: '.$e->reason : ''), ' ·'), $os ? route('ordens.show', ['order' => $os->public_id]) : null);
        });
    }

    /** @param  array<string, mixed>  $mudancas */
    private function mudancas(array $mudancas): string
    {
        $partes = [];
        foreach ($mudancas as $campo => $valor) {
            if ($campo === 'campos' && is_array($valor)) {
                $partes[] = 'Campos alterados: '.implode(', ', array_map(fn ($c): string => AuditAction::fieldLabel((string) $c), $valor));
            } elseif (is_array($valor)) {
                $partes[] = AuditAction::fieldLabel($campo).': '.($valor['de'] ?? 'vazio').' → '.($valor['para'] ?? 'vazio');
            }
        }

        return implode(' · ', $partes);
    }

    private function linkDoAlterado(AuditEntry $a): ?string
    {
        return match (true) {
            $a->subject_public_id === null => null,
            $a->subject_type === 'customer' => route('clientes.show', ['customer' => $a->subject_public_id]),
            $a->subject_type === 'stock_item' => route('estoque.show', ['item' => $a->subject_public_id]),
            $a->subject_type === 'recurring_expense' => route('despesas.index'),
            default => null,
        };
    }

    /** @return Linha */
    private function linha(mixed $quando, ?string $quem, string $oQue, string $detalhe, ?string $link): array
    {
        return ['when' => CarbonImmutable::parse($quando), 'who' => $quem ?? 'Sistema', 'what' => $oQue, 'detail' => $detalhe, 'link' => $link];
    }
}

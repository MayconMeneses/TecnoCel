<section class="cartao" aria-labelledby="titulo-pagamentos" data-payments>
    <h2 id="titulo-pagamentos">Pagamentos</h2>
    @if ($feedback !== '')
        <p class="aviso sucesso" role="status">{{ $feedback }}</p>
    @endif
    @error('requestKey') <p class="erro" role="alert">{{ $message }}</p> @enderror
    <dl class="saldo" data-balance>
        <dt>Valor aprovado</dt><dd>{{ $balance->approved?->format() ?? 'sem orçamento aprovado' }}</dd>
        @if (! $balance->adjustments->isZero())
            <dt>Ajustes</dt><dd>{{ $balance->adjustments->format() }}</dd>
        @endif
        <dt>Recebido</dt><dd data-received>{{ $balance->received->format() }}</dd>
        @if ($balance->charged !== null)
            <dt>Valor cobrado</dt><dd>{{ $balance->charged->format() }}</dd>
            <dt>A receber</dt><dd data-receivable>{{ $balance->receivable?->format() }}</dd>
        @endif
    </dl>
    @if ($payments->isNotEmpty())
        <ul class="lista-pagamentos">
            @foreach ($payments as $p)
                <li wire:key="pagamento-{{ $p->id }}">
                    <strong>{{ $p->type->label() }}: {{ $p->amount->format() }}</strong>
                    <span>{{ $p->method->label() }} · {{ $p->occurred_at->timezone('America/Fortaleza')->format('d/m/Y H:i') }} por {{ $p->recordedBy?->name }}</span>
                    @if ($resumo = \App\Domain\Finance\Card\PaymentSummary::forPayment($p))
                        <span data-pagamento-resumo>{{ $resumo }}@if ($payShowFee && ($taxa = \App\Domain\Finance\Card\PaymentSummary::fee($p))) · {{ $taxa }}@endif</span>
                    @endif
                    @if ($p->reason !== null)
                        <span>Motivo: {{ $p->reason }}</span>
                    @endif
                    @if ($canRefund && $p->type === \App\Domain\Finance\Enums\PaymentType::Payment)
                        <button class="perigo" type="button" wire:click="startRefund({{ $p->id }})"><x-icone nome="bloquear" />Estornar</button>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
    @if ($refundOf !== null)
        <form wire:submit="refund" data-refund-form>
            <p>
                <label for="refund-amount">Valor do estorno (R$)</label>
                <input id="refund-amount" type="text" inputmode="decimal" maxlength="14" wire:model="refundAmount">
                @error('refundAmount') <span class="erro" role="alert">{{ $message }}</span> @enderror
            </p>
            <p>
                <label for="refund-reason">Motivo do estorno</label>
                <input id="refund-reason" type="text" maxlength="300" wire:model="refundReason">
                @error('refundReason') <span class="erro" role="alert">{{ $message }}</span> @enderror
            </p>
            <button type="submit" wire:loading.attr="disabled" wire:target="refund" wire:confirm="Registrar o estorno? O lançamento não pode ser editado depois."><x-icone nome="check" />Registrar estorno</button>
        </form>
    @endif
    @if ($canRecord && $balance->acceptsMoney && $balance->limit->isPositive())
        @if ($deliveryReceives)
            <details class="mais-detalhes" wire:ignore.self wire:key="receber-antes" data-receber-antes>
                <summary>Receber sem entregar agora</summary>
        @endif
        <form wire:submit="record" data-payment-form>
            <p>Pode receber até {{ $balance->limit->format() }}.</p>
            <p>
                <label for="payment-method">Forma de pagamento</label>
                <select id="payment-method" wire:model.live="method">
                    <option value="">Escolha a forma</option>
                    @foreach ($methods as $m)
                        <option value="{{ $m->value }}">{{ $m->label() }}</option>
                    @endforeach
                </select>
                @error('method') <span class="erro" role="alert">{{ $message }}</span> @enderror
            </p>
            <p>
                <label for="payment-amount">Valor recebido (R$)</label>
                <input id="payment-amount" type="text" inputmode="decimal" maxlength="14" wire:model.blur="amount" placeholder="150,00">
                @error('amount') <span class="erro" role="alert">{{ $message }}</span> @enderror
            </p>
            @include('livewire.finance.partials.pagamento')
            <button type="submit" class="principal" wire:loading.attr="disabled" wire:target="record"><x-icone nome="check" />Registrar pagamento</button>
        </form>
        @if ($deliveryReceives)
            </details>
        @endif
    @elseif (! $balance->acceptsMoney)
        <p class="aviso" role="status">Esta ordem não recebe pagamento: é preciso orçamento aprovado e a ordem não pode estar sem conserto nem ser retorno coberto pela garantia.</p>
    @endif
</section>

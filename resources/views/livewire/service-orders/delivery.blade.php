<div data-delivery>
    @if (session('delivery_status'))
        <p class="aviso sucesso" role="status">{{ session('delivery_status') }}</p>
    @endif
    @if ($order->status === \App\Domain\ServiceOrders\Enums\ServiceOrderStatus::Delivered)
        <section class="cartao" aria-labelledby="titulo-entrega">
            <h2 id="titulo-entrega">Entrega</h2>
            <p>Retirado por: {{ $order->delivered_to_name }}</p>
            <p>Entregue por: {{ $order->deliveredBy?->name }}</p>
            <p>Data e hora: {{ $order->delivered_at?->timezone('America/Fortaleza')->format('d/m/Y H:i') }} (horário de Fortaleza)</p>
            @if ($canSeeValues)
                <p>Valor cobrado: {{ $chargedFixed?->format() }}</p>
            @endif
        </section>
    @elseif ($canDeliver)
        <section class="cartao" aria-labelledby="titulo-entrega">
            <h2 id="titulo-entrega">Registrar entrega</h2>
            @error('os') <p class="erro" role="alert">{{ $message }}</p> @enderror
            @error('transition') <p class="erro" role="alert">{{ $message }}</p> @enderror
            @error('requestKey') <p class="erro" role="alert">{{ $message }}</p> @enderror
            @error('chargedBaseAmount') <p class="erro" role="alert">{{ $message }}</p> @enderror
            @if ($canSeeValues && $charged === null)
                <p class="aviso" role="status">Esta ordem não tem orçamento aprovado; não é possível fixar o valor cobrado.</p>
            @else
                @if ($charged !== null)
                    <p data-charged>Valor cobrado: <strong>{{ $charged->format() }}</strong></p>
                @endif
                <p class="dica">O valor é fixado agora. A entrega com saldo pendente é permitida.</p>
                <form wire:submit="deliver">
                    <p>
                        <label for="delivered-to-name">Quem retirou o aparelho</label>
                        <input id="delivered-to-name" type="text" maxlength="120" autocomplete="off" wire:model="deliveredToName">
                        @error('deliveredToName') <span class="erro" role="alert">{{ $message }}</span> @enderror
                    </p>
                    @if ($canReceive)
                        <fieldset class="opcoes-grandes" data-entrega-receber>
                            <legend>Pagamento</legend>
                            <label><input type="radio" name="entrega-receber" wire:model.live="receive" value="now"> Receber agora</label>
                            <label><input type="radio" name="entrega-receber" wire:model.live="receive" value="later"> Entregar sem receber agora</label>
                        </fieldset>
                        @if ($receive !== 'later')
                            <p>
                                <label for="entrega-pay-method">Forma de pagamento</label>
                                <select id="entrega-pay-method" wire:model.live="method">
                                    <option value="">Escolha a forma</option>
                                    @foreach ($methods as $m)
                                        <option value="{{ $m->value }}">{{ $m->label() }}</option>
                                    @endforeach
                                </select>
                                @error('method') <span class="erro" role="alert">{{ $message }}</span> @enderror
                            </p>
                            <p>
                                <label for="entrega-pay-amount">Valor recebido (R$)</label>
                                <input id="entrega-pay-amount" type="text" inputmode="decimal" maxlength="14" wire:model.blur="amount">
                                @error('amount') <span class="erro" role="alert">{{ $message }}</span> @enderror
                            </p>
                            @include('livewire.finance.partials.pagamento')
                        @endif
                    @endif
                    @error('amount') @if (! $canReceive) <p class="erro" role="alert">{{ $message }}</p> @endif @enderror
                    @if ($canCredit)
                        {{-- D-72: o saldo que ficar sem pagar vai para a aba Fiado, com a data combinada. --}}
                        <p><label><input type="checkbox" wire:model.live="credit" data-entrega-fiado> Deixar o saldo que faltar no fiado</label></p>
                        @if ($credit)
                            <p>
                                <label for="delivery-credit-due">Data combinada para pagar (opcional)</label>
                                <input id="delivery-credit-due" type="date" wire:model="creditDueOn">
                                @error('dueOn') <span class="erro" role="alert">{{ $message }}</span> @enderror
                            </p>
                        @endif
                        @error('credit') <span class="erro" role="alert">{{ $message }}</span> @enderror
                    @endif
                    <button type="submit" class="principal" wire:loading.attr="disabled" wire:target="deliver"
                        wire:confirm="Registrar a entrega? Depois disso a ordem não muda mais."><x-icone nome="check" />{{ $canReceive && $receive !== 'later' ? 'Receber e registrar entrega' : 'Registrar entrega' }}</button>
                </form>
            @endif
        </section>
    @endif
</div>

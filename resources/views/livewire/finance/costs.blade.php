<section class="cartao" aria-labelledby="titulo-custos" data-costs>
    <h2 id="titulo-custos">Custos da ordem</h2>
    @if ($feedback !== '')
        <p class="aviso sucesso" role="status">{{ $feedback }}</p>
    @endif
    <p data-costs-total>Total de custos: <strong>{{ $total->format() }}</strong> (sem os anulados)</p>
    @if ($costs->isEmpty())
        <p>Nenhum custo lançado.</p>
    @else
        <ul class="lista-custos">
            @foreach ($costs as $c)
                <li wire:key="custo-{{ $c->id }}" @if ($c->voided_at !== null) data-voided @endif>
                    <strong>{{ $c->kind->label() }}: {{ $c->description }}</strong>
                    <span>{{ $c->quantity }} un. · {{ $c->amount->format() }}{{ $c->stock_item_id === null ? '' : ' · do estoque' }}</span>
                    <span>{{ $c->incurred_at->timezone('America/Fortaleza')->format('d/m/Y H:i') }} por {{ $c->recordedBy?->name }}</span>
                    @if ($c->voided_at !== null)
                        <span>Anulado em {{ $c->voided_at->timezone('America/Fortaleza')->format('d/m/Y H:i') }} por {{ $c->voidedBy?->name }}. Motivo: {{ $c->voided_reason }}</span>
                    @elseif ($canVoid)
                        <span>
                            <label for="void-reason-{{ $c->id }}">Motivo da anulação</label>
                            <input id="void-reason-{{ $c->id }}" type="text" maxlength="200" wire:model="voidReasons.{{ $c->id }}">
                            <button class="perigo" type="button" wire:click="void({{ $c->id }})" wire:confirm="Anular este custo? A linha fica no histórico e o valor sai do total."><x-icone nome="bloquear" />Anular</button>
                        </span>
                    @endif
                </li>
            @endforeach
        </ul>
        @error('voidReason') <p class="erro" role="alert">{{ $message }}</p> @enderror
    @endif
    <form wire:submit="record">
        @if ($stockOptions->isNotEmpty())
            <p>
                <label for="cost-stock">Peça do estoque (opcional)</label>
                <select id="cost-stock" wire:model.live="stockItem">
                    <option value="">Não veio do estoque</option>
                    @foreach ($stockOptions as $i)
                        <option value="{{ $i->public_id }}">{{ $i->name }} · {{ $i->balance() }} em estoque</option>
                    @endforeach
                </select>
                @error('stockItem') <span class="erro" role="alert">{{ $message }}</span> @enderror
            </p>
        @endif
        @if ($stockItem === '')
            <p>
                <label for="cost-kind">Categoria</label>
                <select id="cost-kind" wire:model="kind">
                    <option value="">Escolha a categoria</option>
                    @foreach ($kinds as $k)
                        <option value="{{ $k->value }}">{{ $k->label() }}</option>
                    @endforeach
                </select>
                @error('kind') <span class="erro" role="alert">{{ $message }}</span> @enderror
            </p>
            <p>
                <label for="cost-description">Descrição</label>
                <input id="cost-description" type="text" maxlength="200" wire:model="description">
                @error('description') <span class="erro" role="alert">{{ $message }}</span> @enderror
            </p>
        @else
            <p class="dica">Ao lançar, a peça sai do estoque. Se o custo for anulado, ela volta.</p>
        @endif
        <p>
            <label for="cost-quantity">Quantidade</label>
            <input id="cost-quantity" type="text" inputmode="numeric" maxlength="4" wire:model="quantity">
            @error('quantity') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        <p>
            <label for="cost-amount">Custo total da linha (R$)</label>
            <input id="cost-amount" type="text" inputmode="decimal" maxlength="14" wire:model="amount" placeholder="150,00">
            @if ($stockItem !== '') <span class="dica">Em branco, usa o custo cadastrado no estoque vezes a quantidade.</span> @endif
            @error('amount') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        <button type="submit" wire:loading.attr="disabled" wire:target="record"><x-icone nome="check" />Lançar custo</button>
    </form>
</section>

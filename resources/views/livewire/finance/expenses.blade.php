@php($meses = ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'])
<div>
    <x-titulo icone="despesas">Despesas da loja</x-titulo>
    <p class="dica">Aluguel, energia, salários e outros gastos da loja. Peça usada numa OS entra como custo da OS; peça vendida no balcão leva o custo na própria venda. Compra de mercadoria para o estoque não é despesa: o custo entra no lucro quando o item é vendido.</p>
    @if ($feedback !== '')
        <p class="aviso sucesso" role="status">{{ $feedback }}</p>
    @endif

    <livewire:finance.recurring-expenses key="despesas-fixas" />

    <form wire:submit="record" class="cartao" aria-labelledby="titulo-nova-despesa">
        <h2 id="titulo-nova-despesa">Lançar despesa</h2>
        <p>
            <label for="expense-category">Categoria</label>
            <select id="expense-category" wire:model="category">
                <option value="">Escolha a categoria</option>
                @foreach ($categories as $c)
                    <option value="{{ $c->value }}">{{ $c->label() }}</option>
                @endforeach
            </select>
            @error('category') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        <p>
            <label for="expense-description">Descrição</label>
            <input id="expense-description" type="text" wire:model="description" placeholder="Ex.: aluguel de novembro" autocomplete="off" maxlength="200">
            @error('description') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        <div class="campos-linha">
            <p>
                <label for="expense-amount">Valor (R$)</label>
                <input id="expense-amount" type="text" inputmode="decimal" wire:model="amount" placeholder="0,00" autocomplete="off" maxlength="16">
                @error('amount') <span class="erro" role="alert">{{ $message }}</span> @enderror
            </p>
            <p>
                <label for="expense-day">Dia da despesa</label>
                <input id="expense-day" type="date" wire:model="day">
                @error('day') <span class="erro" role="alert">{{ $message }}</span> @enderror
            </p>
        </div>
        <p class="acoes"><button type="submit" class="principal"><x-icone nome="check" />Lançar despesa</button></p>
    </form>

    <section class="cartao" aria-labelledby="titulo-despesas-mes">
        <header class="relatorio-cabeca">
            <h2 id="titulo-despesas-mes">Despesas de {{ $meses[$month->month - 1] }} de {{ $month->year }}</h2>
            <p class="dica">Total do mês: <strong data-total-despesas>{{ $total->format() }}</strong></p>
        </header>
        @include('livewire.finance.partials.mes', ['id' => 'despesas-mes'])
        @if ($expenses->isEmpty())
            <p class="aviso" role="status">Nenhuma despesa neste mês.</p>
        @else
            <ul class="lancamentos">
                @foreach ($expenses as $e)
                    <li wire:key="despesa-{{ $e->id }}" @if ($e->voided_at) class="anulado" @endif>
                        <div class="lancamento-linha">
                            <span>{{ $e->description }} <span class="dica">· {{ $e->category->label() }}@if ($e->recurring_expense_id) · despesa fixa @endif · {{ $e->spent_at->timezone('America/Fortaleza')->format('d/m/Y') }}</span></span>
                            <strong>{{ $e->amount->format() }}</strong>
                        </div>
                        @if ($e->voided_at)
                            <p class="dica">Anulada: {{ $e->voided_reason }}</p>
                        @else
                            <form wire:submit="void({{ $e->id }})" class="anular">
                                <label for="motivo-despesa-{{ $e->id }}">Motivo para anular</label>
                                <input id="motivo-despesa-{{ $e->id }}" type="text" wire:model="voidReasons.{{ $e->id }}" maxlength="200" autocomplete="off">
                                <button class="perigo" type="submit"><x-icone nome="bloquear" />Anular despesa</button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
            @include('livewire.finance.partials.paginas', ['rows' => $expenses])
            @error('voidReason') <p class="erro" role="alert">{{ $message }}</p> @enderror
        @endif
    </section>
</div>

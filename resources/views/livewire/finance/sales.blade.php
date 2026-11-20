@php($meses = ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'])
<div>
    <h1>Vendas de peças e acessórios</h1>
    <p class="dica">Venda no balcão, fora de ordem de serviço. Não controla estoque e não é nota fiscal.</p>
    @if ($feedback !== '')
        <p class="aviso sucesso" role="status">{{ $feedback }}</p>
    @endif

    <form wire:submit="record" class="cartao" aria-labelledby="titulo-nova-venda">
        <h2 id="titulo-nova-venda">Registrar venda</h2>
        <fieldset class="opcoes-grandes opcoes-linha">
            <legend>Item</legend>
            @foreach ($kinds as $k)
                <label><input type="radio" name="kind" wire:model="kind" value="{{ $k->value }}"> {{ $k->label() }}</label>
            @endforeach
            @error('kind') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </fieldset>
        <p>
            <label for="sale-description">Descrição</label>
            <input id="sale-description" type="text" wire:model="description" placeholder="Ex.: capinha iPhone 13" autocomplete="off" maxlength="200">
            @error('description') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        <div class="campos-linha">
            <p>
                <label for="sale-quantity">Quantidade</label>
                <input id="sale-quantity" type="text" inputmode="numeric" wire:model="quantity" autocomplete="off" maxlength="4">
                @error('quantity') <span class="erro" role="alert">{{ $message }}</span> @enderror
            </p>
            <p>
                <label for="sale-price">Preço de venda, cada (R$)</label>
                <input id="sale-price" type="text" inputmode="decimal" wire:model="unitPrice" placeholder="0,00" autocomplete="off" maxlength="14">
                @error('unitPrice') <span class="erro" role="alert">{{ $message }}</span> @enderror
            </p>
            <p>
                <label for="sale-cost">Custo, cada (R$, opcional)</label>
                <input id="sale-cost" type="text" inputmode="decimal" wire:model="unitCost" placeholder="0,00" autocomplete="off" maxlength="14">
                @error('unitCost') <span class="erro" role="alert">{{ $message }}</span> @enderror
            </p>
        </div>
        <p class="dica">O custo é quanto a loja pagou pelo item; com ele, o relatório mostra o lucro da venda.</p>
        <fieldset class="opcoes-grandes opcoes-linha">
            <legend>Forma de pagamento</legend>
            @foreach ($methods as $m)
                <label><input type="radio" name="method" wire:model="method" value="{{ $m->value }}"> {{ $m->label() }}</label>
            @endforeach
            @error('method') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </fieldset>
        <p class="acoes"><button type="submit" class="principal">Registrar venda</button></p>
    </form>

    <section class="cartao" aria-labelledby="titulo-vendas-mes">
        <header class="relatorio-cabeca">
            <h2 id="titulo-vendas-mes">Vendas de {{ $meses[$month->month - 1] }} de {{ $month->year }}</h2>
            <p class="dica">Total do mês: <strong data-total-vendas>{{ $total->format() }}</strong></p>
        </header>
        @if ($sales->isEmpty())
            <p class="aviso" role="status">Nenhuma venda neste mês.</p>
        @else
            <ul class="lancamentos">
                @foreach ($sales as $s)
                    <li wire:key="venda-{{ $s->id }}" @if ($s->voided_at) class="anulado" @endif>
                        <div class="lancamento-linha">
                            <span>{{ $s->quantity }} × {{ $s->description }} <span class="dica">· {{ $s->kind->label() }} · {{ $s->method->label() }} · {{ $s->sold_at->timezone('America/Fortaleza')->format('d/m H:i') }}</span></span>
                            <strong>{{ $s->amount->format() }}</strong>
                        </div>
                        @if ($s->voided_at)
                            <p class="dica">Anulada: {{ $s->voided_reason }}</p>
                        @elseif ($canVoid)
                            <form wire:submit="void({{ $s->id }})" class="anular">
                                <label for="motivo-venda-{{ $s->id }}">Motivo para anular</label>
                                <input id="motivo-venda-{{ $s->id }}" type="text" wire:model="voidReasons.{{ $s->id }}" maxlength="200" autocomplete="off">
                                <button type="submit">Anular venda</button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
            @error('voidReason') <p class="erro" role="alert">{{ $message }}</p> @enderror
        @endif
    </section>
</div>

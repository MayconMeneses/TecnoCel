@php($meses = ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'])
<div>
    <x-titulo icone="vendas">Vendas no balcão</x-titulo>
    @include('livewire.finance.partials.abas-vendas')
    <p class="dica">Peças, acessórios e aparelhos vendidos fora de ordem de serviço. Escolhendo do estoque, a quantidade sai sozinha. Não é nota fiscal.</p>
    @if ($feedback !== '')
        <p class="aviso sucesso" role="status">{{ $feedback }}</p>
        @if ($termUrl !== '')
            <p><a class="botao principal" href="{{ $termUrl }}" target="_blank" rel="noopener" data-termo><x-icone nome="baixar" />Baixar termo de garantia (PDF)</a></p>
            @include('livewire.finance.partials.aviso-logo')
        @endif
    @endif

    @if ($usesStock)
        <livewire:finance.cart key="carrinho" />
    @endif

    <form wire:submit="record" class="cartao" aria-labelledby="titulo-nova-venda">
        <h2 id="titulo-nova-venda">Venda avulsa ou de aparelho</h2>
        <p class="dica">Para um item fora do estoque, ou para escolher o item na lista.</p>
        <fieldset class="opcoes-grandes opcoes-linha">
            <legend>Item</legend>
            @foreach ($kinds as $k)
                <label><input type="radio" name="kind" wire:model.live="kind" value="{{ $k->value }}"> {{ $k->label() }}</label>
            @endforeach
            @error('kind') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </fieldset>
        @if ($usesStock)
            <p>
                <label for="sale-stock">Do estoque (opcional)</label>
                <select id="sale-stock" wire:model.live="stockItem">
                    <option value="">Venda avulsa, fora do estoque</option>
                    @foreach ($stockOptions as $i)
                        <option value="{{ $i->public_id }}">{{ $i->name }}@if ($i->device_imei) · IMEI {{ $i->device_imei }}@endif · {{ $i->balance() }} em estoque</option>
                    @endforeach
                </select>
                @error('stockItem') <span class="erro" role="alert">{{ $message }}</span> @enderror
            </p>
        @endif
        @if ($stockItem === '')
            @if ($kind === 'device')
                @include('livewire.finance.partials.campos-aparelho')
            @else
                <p>
                    <label for="sale-description">Descrição</label>
                    <input id="sale-description" type="text" wire:model="description" placeholder="Ex.: capinha iPhone 13" autocomplete="off" maxlength="200">
                    @error('description') <span class="erro" role="alert">{{ $message }}</span> @enderror
                </p>
            @endif
        @endif
        <div class="campos-linha">
            @if ($kind !== 'device')
                <p>
                    <label for="sale-quantity">Quantidade</label>
                    <input id="sale-quantity" type="text" inputmode="numeric" wire:model.blur="quantity" autocomplete="off" maxlength="4">
                    @error('quantity') <span class="erro" role="alert">{{ $message }}</span> @enderror
                </p>
            @endif
            <p>
                <label for="sale-price">{{ $kind === 'device' ? 'Valor do aparelho (R$)' : 'Preço de venda, cada (R$)' }}</label>
                <input id="sale-price" type="text" inputmode="decimal" wire:model.blur="unitPrice" placeholder="0,00" autocomplete="off" maxlength="14">
                @error('unitPrice') <span class="erro" role="alert">{{ $message }}</span> @enderror
            </p>
            <p>
                <label for="sale-cost">Custo, cada (R$, opcional)</label>
                <input id="sale-cost" type="text" inputmode="decimal" wire:model="unitCost" placeholder="{{ $stockItem !== '' ? 'o do estoque' : '0,00' }}" autocomplete="off" maxlength="14">
                @error('unitCost') <span class="erro" role="alert">{{ $message }}</span> @enderror
            </p>
        </div>
        @if ($kind === 'device')
            @error('quantity') <p class="erro" role="alert">{{ $message }}</p> @enderror
        @endif
        <p class="dica">O custo é quanto a loja pagou pelo item; com ele, o relatório mostra o lucro da venda. Do estoque, em branco usa o custo cadastrado.</p>
        @if ($kind === 'device' || $payCredit)
            @include('livewire.finance.partials.comprador')
        @endif
        <fieldset class="opcoes-grandes opcoes-linha">
            <legend>Forma de pagamento</legend>
            @foreach ($methods as $m)
                <label><input type="radio" name="method" wire:model.live="method" value="{{ $m->value }}"> {{ $m->label() }}</label>
            @endforeach
            @error('method') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </fieldset>
        @include('livewire.finance.partials.pagamento')
        <p class="acoes"><button type="submit" class="principal" wire:loading.attr="disabled" wire:target="record"><x-icone nome="check" />Registrar venda</button></p>
    </form>

    <section class="cartao" aria-labelledby="titulo-vendas-mes">
        <header class="relatorio-cabeca">
            <h2 id="titulo-vendas-mes">Vendas de {{ $meses[$month->month - 1] }} de {{ $month->year }}</h2>
            <p class="dica">Total vendido no mês (com o fiado): <strong data-total-vendas>{{ $total->format() }}</strong></p>
        </header>
        @if ($sales->isEmpty())
            <p class="aviso" role="status">Nenhuma venda neste mês.</p>
        @else
            <ul class="lancamentos">
                @foreach ($sales as $s)
                    <li wire:key="venda-{{ $s->id }}" @if ($s->voided_at) class="anulado" @endif>
                        <div class="lancamento-linha">
                            <span>{{ $s->quantity }} × {{ $s->description }} <span class="dica">· {{ $s->kind->label() }}@if ($s->device_condition) ({{ $s->device_condition->label() }})@endif @if ($s->stock_item_id) · do estoque @endif · {{ $s->method?->label() ?? 'Fiado' }} · {{ $s->sold_at->timezone('America/Fortaleza')->format('d/m H:i') }}</span></span>
                            <strong>{{ $s->amount->format() }}</strong>
                        </div>
                        @if ($s->device_imei)
                            <p class="dica">IMEI {{ $s->device_imei }}</p>
                        @endif
                        @if ($resumo = \App\Domain\Finance\Card\PaymentSummary::forSale($s))
                            <p class="dica" data-pagamento-resumo>{{ $resumo }}@if ($showFee && ($taxa = \App\Domain\Finance\Card\PaymentSummary::fee($s))) · {{ $taxa }}@endif</p>
                        @endif
                        @if ($s->hasWarrantyTerm() && ! $s->voided_at)
                            <p><a href="{{ route('vendas.termo', ['sale' => $s->public_id]) }}" target="_blank" rel="noopener">Termo de garantia (PDF)</a></p>
                        @endif
                        @if ($s->voided_at)
                            <p class="dica">Anulada: {{ $s->voided_reason }}</p>
                        @elseif ($canVoid)
                            <form wire:submit="void({{ $s->id }})" class="anular">
                                <label for="motivo-venda-{{ $s->id }}">Motivo para anular</label>
                                <input id="motivo-venda-{{ $s->id }}" type="text" wire:model="voidReasons.{{ $s->id }}" maxlength="200" autocomplete="off">
                                <button class="perigo" type="submit"><x-icone nome="bloquear" />Anular venda</button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
            @error('voidReason') <p class="erro" role="alert">{{ $message }}</p> @enderror
        @endif
    </section>
</div>

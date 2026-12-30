@php($meses = ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'])
<div>
    <x-titulo icone="vendas">Vendas no balcão</x-titulo>
    @include('livewire.finance.partials.abas-vendas')
    <p class="dica">Peças, acessórios e aparelhos vendidos fora de ordem de serviço, um ou vários de uma vez. Do estoque, a quantidade sai sozinha. Não é nota fiscal. @can('printer.configure')<a href="{{ route('impressoras.index') }}">Impressora de cupom</a>@endcan</p>
    @if ($feedback !== '')
        <p class="aviso sucesso" role="status">{{ $feedback }}</p>
    @endif

    <livewire:finance.cart key="carrinho" />

    <section class="cartao" aria-labelledby="titulo-vendas-mes">
        <header class="relatorio-cabeca">
            <h2 id="titulo-vendas-mes">Vendas de {{ $meses[$month->month - 1] }} de {{ $month->year }}</h2>
            <p class="dica">Total vendido no mês (com o fiado): <strong data-total-vendas>{{ $total->format() }}</strong></p>
        </header>
        @include('livewire.finance.partials.mes', ['id' => 'vendas-mes'])
        @if ($sales->isEmpty())
            <p class="aviso" role="status">Nenhuma venda neste mês.</p>
        @else
            <ul class="lancamentos">
                @foreach ($sales as $s)
                    <li wire:key="venda-{{ $s->id }}" id="venda-{{ $s->public_id }}" @if ($s->voided_at) class="anulado" @endif>
                        <div class="lancamento-linha">
                            <span>{{ $s->quantity }} × {{ $s->description }} <span class="dica">· {{ $s->kind->label() }}@if ($s->device_condition) ({{ $s->device_condition->label() }})@endif @if ($s->stock_item_id) · do estoque @endif · {{ $s->method?->label() ?? 'Fiado' }} · {{ $s->sold_at->timezone('America/Fortaleza')->format('d/m H:i') }}</span></span>
                            <strong>{{ $s->amount->format() }}</strong>
                        </div>
                        @if ($s->discount_amount->isPositive())
                            <p class="dica" data-venda-desconto>Valor {{ $s->amount->add($s->discount_amount)->format() }} · Desconto {{ $s->discount_amount->format() }} · dado por {{ $s->recordedBy?->name }}</p>
                        @endif
                        @if ($s->device_imei)
                            <p class="dica">IMEI {{ $s->device_imei }}</p>
                        @endif
                        @if ($resumo = \App\Domain\Finance\Card\PaymentSummary::forSale($s))
                            <p class="dica" data-pagamento-resumo>{{ $resumo }}@if ($showFee && ($taxa = \App\Domain\Finance\Card\PaymentSummary::fee($s))) · {{ $taxa }}@endif</p>
                        @endif
                        @if ($s->hasWarrantyTerm() && ! $s->voided_at)
                            <x-imprimir-termo :url="route('vendas.termo', ['sale' => $s->public_id])" />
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
            @include('livewire.finance.partials.paginas', ['rows' => $sales])
            @error('voidReason') <p class="erro" role="alert">{{ $message }}</p> @enderror
        @endif
    </section>
</div>

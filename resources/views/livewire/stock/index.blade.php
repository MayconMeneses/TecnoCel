<div>
    <x-titulo icone="estoque">Estoque</x-titulo>
    @include('livewire.finance.partials.abas-vendas')
    @if (session('estoque'))
        <p class="sucesso" role="status">{{ session('estoque') }}</p>
    @endif
    <p class="dica">Peças, acessórios e aparelhos da loja. O saldo muda com as entradas, as vendas do estoque e os ajustes; tudo fica no histórico do item. Compra de mercadoria não é despesa: o custo entra no lucro quando o item é vendido.</p>

    {{-- O leitor USB ou Bluetooth funciona como teclado: le o codigo neste campo e manda Enter. --}}
    <form wire:submit="scan" class="leitura-codigo" aria-label="Abrir item pelo código">
        <p>
            <label for="stock-code">Código de barras ou IMEI</label>
            <input id="stock-code" type="text" wire:model="code" autocomplete="off" maxlength="60" enterkeyhint="search" placeholder="Leia com o leitor ou digite">
            @error('code') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        <button type="submit">Abrir item</button>
        <button type="button" class="botao-camera suave" data-camera-para="stock-code" data-camera-enviar><x-icone nome="camera" />Ler pela câmera</button>
    </form>

    <section class="cartao" aria-labelledby="titulo-itens">
        <header class="relatorio-cabeca">
            <h2 id="titulo-itens">Itens</h2>
            @if ($canCreate)
                <a class="botao principal" href="{{ route('estoque.novo') }}"><x-icone nome="mais" />Cadastrar item</a>
            @endif
        </header>
        <div class="estoque-filtros">
            <p>
                <label for="stock-kind">Tipo</label>
                <select id="stock-kind" wire:model.live="kind">
                    <option value="">Todos</option>
                    @foreach ($kinds as $k)
                        <option value="{{ $k->value }}">{{ $k->label() }}</option>
                    @endforeach
                </select>
            </p>
            <p>
                <label for="stock-search">Pesquisar por nome, código ou IMEI</label>
                <input id="stock-search" type="search" wire:model.live.debounce.400ms="search" maxlength="80" autocomplete="off">
            </p>
            <p><label><input type="checkbox" wire:model.live="lowOnly"> Só estoque baixo</label></p>
            <p><label><input type="checkbox" wire:model.live="archived"> Mostrar arquivados</label></p>
        </div>
        @if ($items->isEmpty())
            <p class="aviso" role="status">Nenhum item encontrado. Use "Cadastrar item" para começar o estoque.</p>
        @else
            <ul class="lancamentos" data-stock-items>
                @foreach ($items as $i)
                    <li wire:key="item-{{ $i->id }}" @if ($i->archived_at) class="anulado" @endif>
                        <div class="lancamento-linha">
                            <span class="estoque-item-nome">
                                {{-- D-89: miniatura da foto, quando houver. --}}
                                @if ($i->photo_version)
                                    <img class="estoque-miniatura" src="{{ \App\Domain\Stock\StockPhoto::url($i) }}" alt="" width="48" height="48" loading="lazy" data-miniatura>
                                @endif
                                <a href="{{ route('estoque.show', ['item' => $i->public_id]) }}">{{ $i->name }}</a>
                                <span class="dica">· {{ $i->kind->label() }}@if ($i->device_condition) ({{ $i->device_condition->label() }})@endif @if ($i->device_imei) · IMEI {{ $i->device_imei }}@endif @if ($i->barcode) · código {{ $i->barcode }}@endif @if ($i->sale_price) · {{ $i->sale_price->format() }}@endif</span>
                            </span>
                            <strong class="estoque-saldo" data-saldo>{{ $i->balance() }}</strong>
                        </div>
                        @if ($i->isLow())
                            <p class="estoque-baixo">Estoque baixo (mínimo {{ $i->min_quantity }})</p>
                        @endif
                        @if ($i->archived_at)
                            <p class="dica">Arquivado</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>

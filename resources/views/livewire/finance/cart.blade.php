<section class="cartao" aria-labelledby="titulo-carrinho" data-carrinho>
    <h2 id="titulo-carrinho">Carrinho</h2>
    <p class="dica">Ponha no carrinho tudo o que o cliente vai levar e finalize uma vez só, com um pagamento.</p>
    @if ($usesStock)
        {{-- O leitor USB ou Bluetooth funciona como teclado: le o codigo neste campo e manda Enter. --}}
        <form wire:submit="scan" class="leitura-codigo" aria-label="Ler código para o carrinho">
            <p>
                <label for="sale-code">Pesquisar pelo nome ou ler o código de barras ou IMEI</label>
                <input id="sale-code" type="text" wire:model.live.debounce.300ms="code" autocomplete="off" maxlength="60" enterkeyhint="search" placeholder="Ex.: carregador">
                @error('code') <span class="erro" role="alert">{{ $message }}</span> @enderror
            </p>
            <button type="submit"><x-icone nome="mais" />Pôr no carrinho</button>
            <button type="button" class="botao-camera suave" data-camera-para="sale-code" data-camera-enviar><x-icone nome="camera" />Ler pela câmera</button>
        </form>
    @endif
    @if ($cartFeedback !== '')
        <p class="aviso sucesso" role="status">{{ $cartFeedback }}</p>
        @foreach ($termUrls as $i => $url)
            <x-imprimir-termo :url="$url" :numero="count($termUrls) > 1 ? $i + 1 : null" data-termo />
        @endforeach
        @if ($termUrls !== [])
            @include('livewire.finance.partials.aviso-logo')
        @endif
    @endif

    @if ($shelf !== null)
        @include('livewire.finance.partials.prateleira')
        <details class="mais-detalhes" wire:ignore.self data-outro-item @if ($stockItem !== '') open @endif>
            <summary>Vender de outro jeito: fora do estoque ou com outro preço</summary>
            @include('livewire.finance.partials.item-carrinho')
        </details>
    @else
        @include('livewire.finance.partials.item-carrinho')
    @endif

    @error('cart') <p class="erro" role="alert">{{ $message }}</p> @enderror
    @if ($lines === [])
        <p class="dica" data-carrinho-vazio>O carrinho está vazio. {{ $usesStock ? 'Toque no + do produto ou leia o código.' : 'Preencha o item acima.' }} Nada sai do estoque antes de finalizar. O carrinho fica guardado mesmo se você sair da tela.</p>
    @else
        <form wire:submit="checkout" id="receber" class="receber">
            <ul class="lancamentos" data-cart-lines>
                @foreach ($lines as $i => $l)
                    <li wire:key="carrinho-{{ $l['key'] !== '' ? $l['key'] : 'linha-'.$i }}">
                        <p class="lancamento-linha"><span class="carrinho-item-nome">@if (isset($linePhotos[$l['item']]))<img class="estoque-miniatura" src="{{ $linePhotos[$l['item']] }}" alt="" width="48" height="48" data-miniatura>@endif<strong>{{ $l['name'] }}</strong></span>
                            <button class="perigo" type="button" wire:click="remove({{ $i }})" aria-label="Tirar {{ $l['name'] }} do carrinho"><x-icone nome="lixeira" />Tirar</button>
                        </p>
                        <div class="campos-linha">
                            <p>
                                <label for="cart-qtd-{{ $i }}">Quantidade</label>
                                <input id="cart-qtd-{{ $i }}" type="text" inputmode="numeric" wire:model.live.debounce.400ms="lines.{{ $i }}.quantity" maxlength="4" autocomplete="off" @if ($l['device']) readonly @endif>
                                @error('cartQuantity.'.$i) <span class="erro" role="alert">{{ $message }}</span> @enderror
                            </p>
                            <p>
                                <label for="cart-preco-{{ $i }}">Preço, cada (R$)</label>
                                <input id="cart-preco-{{ $i }}" type="text" inputmode="decimal" wire:model.live.debounce.400ms="lines.{{ $i }}.price" maxlength="14" autocomplete="off">
                                @error('cartPrice.'.$i) <span class="erro" role="alert">{{ $message }}</span> @enderror
                            </p>
                        </div>
                    </li>
                @endforeach
            </ul>
            <p class="lancamento-linha"><span>Total</span><strong data-cart-total>{{ $total->format() }}</strong></p>
            @include('livewire.finance.partials.comprador')
            <fieldset class="opcoes-grandes opcoes-linha">
                <legend>Forma de pagamento</legend>
                @foreach ($methods as $m)
                    <label><input type="radio" name="cartMethod" wire:model.live="cartMethod" value="{{ $m->value }}"> {{ $m->label() }}</label>
                @endforeach
            </fieldset>
            @include('livewire.finance.partials.pagamento')
            <p class="acoes"><button type="submit" class="principal" wire:loading.attr="disabled" wire:target="checkout"><x-icone nome="check" />Finalizar venda</button>
                <button type="button" class="perigo" wire:click="abandon" wire:confirm="Desistir da venda e esvaziar o carrinho?" data-desistir-venda><x-icone nome="lixeira" />Desistir da venda</button></p>
        </form>
    @endif
</section>

<div>
    <x-titulo icone="estoque">Cadastrar item no estoque</x-titulo>
    @include('livewire.finance.partials.abas-vendas')
    <form wire:submit="save" class="cartao" aria-labelledby="titulo-novo-item">
        <h2 id="titulo-novo-item">Novo item</h2>
        <fieldset class="opcoes-grandes opcoes-linha">
            <legend>Tipo</legend>
            @foreach ($kinds as $k)
                <label><input type="radio" name="kind" wire:model.live="kind" value="{{ $k->value }}"> {{ $k->label() }}</label>
            @endforeach
            @error('kind') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </fieldset>
        @if ($kind === 'device')
            <p class="dica">Cada aparelho é cadastrado sozinho, com o IMEI. O leitor pode ler o IMEI no código de barras da caixa.</p>
            @include('livewire.finance.partials.campos-aparelho')
        @else
            <p>
                <label for="item-name">Nome do item</label>
                <input id="item-name" type="text" wire:model.live.debounce.300ms="name" autocomplete="off" maxlength="200" placeholder="Ex.: película 3D iPhone 13">
                @error('name') <span class="erro" role="alert">{{ $message }}</span> @enderror
            </p>
            <div class="campos-linha">
                <p>
                    <label for="item-barcode">Código de barras (opcional)</label>
                    {{-- O Enter do leitor so confirma o campo: nao envia o cadastro. --}}
                    <input id="item-barcode" type="text" wire:model.live.debounce.300ms="barcode" wire:keydown.enter.prevent autocomplete="off" maxlength="60" placeholder="Leia com o leitor ou digite">
                    <button type="button" class="botao-camera suave" data-camera-para="item-barcode"><x-icone nome="camera" />Ler pela câmera</button>
                    @error('barcode') <span class="erro" role="alert">{{ $message }}</span> @enderror
                </p>
                <p>
                    <label for="item-quantity">Quantidade que entra</label>
                    <input id="item-quantity" type="text" inputmode="numeric" wire:model="quantity" autocomplete="off" maxlength="5">
                    @error('quantity') <span class="erro" role="alert">{{ $message }}</span> @enderror
                </p>
                <p>
                    <label for="item-minimum">Estoque mínimo (opcional)</label>
                    <input id="item-minimum" type="text" inputmode="numeric" wire:model="minQuantity" autocomplete="off" maxlength="5">
                    @error('minQuantity') <span class="erro" role="alert">{{ $message }}</span> @enderror
                </p>
            </div>
        @endif
        @include('livewire.stock.partials.ja-cadastrado')
        <div class="campos-linha">
            <p>
                <label for="item-cost">Custo, cada (R$, opcional)</label>
                <input id="item-cost" type="text" inputmode="decimal" wire:model="unitCost" autocomplete="off" maxlength="14" placeholder="0,00">
                @error('unitCost') <span class="erro" role="alert">{{ $message }}</span> @enderror
            </p>
            <p>
                <label for="item-price">Preço de venda (R$, opcional)</label>
                <input id="item-price" type="text" inputmode="decimal" wire:model="salePrice" autocomplete="off" maxlength="14" placeholder="0,00">
                @error('salePrice') <span class="erro" role="alert">{{ $message }}</span> @enderror
            </p>
        </div>
        {{-- D-89: o suporte nao poe foto (o envio tambem e recusado no servidor). --}}
        @unless (auth()->user()?->isSupport())
        <p>
            <label for="item-photo">Foto do item (opcional)</label>
            <input id="item-photo" type="file" wire:model="photo" accept="image/jpeg,image/png,image/webp">
            @error('photo') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        <p class="dica">JPEG, PNG ou WebP de até {{ \App\Domain\Stock\StockPhoto::MAX_LABEL }}. No celular, dá para tirar a foto na hora ou escolher da galeria. Com foto, o item aparece com a imagem na busca do estoque e na venda.</p>
        @endunless
        <p class="dica">Não lance esta compra também em Despesas: o custo do item entra no lucro quando ele for vendido.</p>
        <p class="acoes">
            <button type="submit" class="principal" wire:loading.attr="disabled" wire:target="photo,save"><x-icone nome="mais" />Cadastrar item</button>
            <a class="botao" href="{{ route('estoque.index') }}">Voltar ao estoque</a>
        </p>
    </form>
</div>

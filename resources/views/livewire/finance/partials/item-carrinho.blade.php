{{-- D-74: item para o carrinho (CartItemForm): da lista do estoque, avulso ou aparelho digitado. --}}
<form wire:submit="addItem" class="item-carrinho" aria-labelledby="titulo-item-carrinho" data-item-carrinho>
    <h3 id="titulo-item-carrinho">Adicionar item</h3>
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
                <option value="">Item fora do estoque</option>
                @foreach ($stockOptions as $i)
                    <option value="{{ $i->public_id }}">{{ $i->name }}{{ $i->device_imei ? ' · IMEI '.$i->device_imei : '' }} · {{ $i->balance() }} em estoque</option>
                @endforeach
            </select>
            @error('stockItem') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        {{-- D-89: foto do item escolhido. --}}
        @if ($chosenPhoto)
            <p><img class="estoque-foto venda-foto" src="{{ $chosenPhoto }}" alt="Foto do item escolhido" width="160" height="160" data-foto-escolhida></p>
        @endif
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
        @if ($stockItem === '')
            <p>
                <label for="sale-cost">Custo, cada (R$, opcional)</label>
                <input id="sale-cost" type="text" inputmode="decimal" wire:model="unitCost" placeholder="0,00" autocomplete="off" maxlength="14">
                @error('unitCost') <span class="erro" role="alert">{{ $message }}</span> @enderror
            </p>
        @endif
    </div>
    @if ($kind === 'device')
        @error('quantity') <p class="erro" role="alert">{{ $message }}</p> @enderror
    @endif
    <p class="dica">{{ $stockItem === '' ? 'O custo é quanto a loja pagou pelo item; com ele, o relatório mostra o lucro da venda.' : 'Do estoque, o custo é o cadastrado no item.' }}</p>
    <p class="acoes"><button type="submit" wire:loading.attr="disabled" wire:target="addItem"><x-icone nome="mais" />Adicionar ao carrinho</button></p>
</form>

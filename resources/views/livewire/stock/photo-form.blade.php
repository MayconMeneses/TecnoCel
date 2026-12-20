{{-- D-89: foto opcional do item do estoque. --}}
<section class="cartao" aria-labelledby="titulo-foto-item" data-foto-item>
    <h2 id="titulo-foto-item">Foto</h2>
    @if ($photoMessage !== '')
        <p class="aviso sucesso" role="status">{{ $photoMessage }}</p>
    @endif
    @if ($url)
        <p><img class="estoque-foto" src="{{ $url }}" alt="Foto de {{ $item->name }}" width="240" height="240" data-foto-atual></p>
    @else
        <p class="dica">Sem foto. {{ $canEdit ? 'Com foto, o item aparece com a imagem na lista do estoque e na venda.' : '' }}</p>
    @endif
    @if ($canEdit)
        <form wire:submit="save">
            <p>
                <label for="stock-photo">{{ $url ? 'Trocar a foto' : 'Escolher foto' }}</label>
                <input id="stock-photo" type="file" wire:model="photo" accept="image/jpeg,image/png,image/webp">
                @error('photo') <span class="erro" role="alert">{{ $message }}</span> @enderror
            </p>
            <p class="dica">JPEG, PNG ou WebP de até {{ \App\Domain\Stock\StockPhoto::MAX_LABEL }}. No celular, dá para tirar a foto na hora ou escolher da galeria.</p>
            <p class="acoes">
                <button type="submit" class="principal" wire:loading.attr="disabled" wire:target="photo,save"><x-icone nome="salvar" />Salvar foto</button>
                @if ($url)
                    <button class="perigo" type="button" wire:click="remove" wire:confirm="Tirar a foto deste item?"><x-icone nome="lixeira" />Tirar foto</button>
                @endif
            </p>
        </form>
    @endif
</section>

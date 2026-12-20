<section class="cartao" aria-labelledby="titulo-logo" data-logo-loja>
    <h2 id="titulo-logo">Logotipo da loja</h2>
    <p class="dica">Sai no topo do sistema, no canto direito do termo de garantia e, bem clarinho, como marca d'água ocupando a folha. Enquanto não houver logotipo da loja, fica a logo do sistema. Use PNG ou JPEG. Logotipo com letras brancas e fundo transparente sai sobre fundo escuro, como foi desenhado; os outros, sobre fundo branco. A imagem é recortada e reduzida para 600 px.</p>
    @if ($logoMessage !== '')
        <p class="aviso sucesso" role="status">{{ $logoMessage }}</p>
    @endif
    @if ($preview)
        <p><img class="logo-previa" src="{{ $preview }}" alt="Logotipo atual da loja" width="200" height="200"></p>
    @else
        <p>Nenhum logotipo cadastrado.</p>
    @endif
    <form wire:submit="save">
        <p>
            <label for="store-logo">Escolher imagem</label>
            <input id="store-logo" type="file" wire:model="logo" accept="image/jpeg,image/png,image/webp">
            @error('logo') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        <p class="acoes">
            <button type="submit" class="principal" wire:loading.attr="disabled" wire:target="logo,save"><x-icone nome="salvar" />Salvar logotipo</button>
            @if ($preview)
                <button class="perigo" type="button" wire:click="remove" wire:confirm="Remover o logotipo da loja?"><x-icone nome="lixeira" />Remover logotipo</button>
            @endif
        </p>
    </form>
</section>

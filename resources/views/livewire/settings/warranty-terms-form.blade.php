<section class="cartao" aria-labelledby="titulo-garantia-loja" data-warranty-settings>
    <h2 id="titulo-garantia-loja">Garantia da loja</h2>
    <p>A garantia legal vale sempre e não pode ser reduzida. Aqui a loja só pode acrescentar dias de garantia contratual.</p>
    @if ($message !== '')
        <p class="aviso sucesso" role="status">{{ $message }}</p>
    @endif
    <form wire:submit="save">
        <p>
            <label for="contractualDays">Garantia contratual adicional (dias)</label>
            <input id="contractualDays" type="text" inputmode="numeric" maxlength="4" wire:model="contractualDays" aria-describedby="contractualDays-ajuda">
            <span id="contractualDays-ajuda">De 0 a 3650 dias, somados à garantia legal.</span>
            @error('contractualDays') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        <p>
            <label for="termsText">Termo de garantia (versão {{ $termsVersion }})</label>
            <textarea id="termsText" rows="6" maxlength="8000" wire:model="termsText" aria-describedby="termsText-ajuda"></textarea>
            <span id="termsText-ajuda">O termo deve ser validado juridicamente antes do uso em produção. Cada mudança no texto cria uma versão nova; as ordens já entregues guardam o termo do dia.</span>
            @error('termsText') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        <div class="acoes">
            <button type="submit" wire:loading.attr="disabled" wire:target="save"><x-icone nome="salvar" />Salvar garantia da loja</button>
        </div>
    </form>
</section>

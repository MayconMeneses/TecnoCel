<section class="cartao" aria-labelledby="titulo-etiqueta" data-etiqueta-config>
    <h2 id="titulo-etiqueta">Etiqueta com QR Code (opcional)</h2>
    <p>Para colar no aparelho recebido. A equipe abre a ordem apontando a câmera. Precisa de uma impressora de etiquetas.</p>
    @if ($message !== '')
        <p class="aviso sucesso" role="status">{{ $message }}</p>
    @endif
    <form wire:submit="save">
        <p>
            <label for="order-label-size">Tamanho da etiqueta</label>
            <select id="order-label-size" wire:model="size">
                <option value="">Não usar etiqueta</option>
                @foreach ($sizes as $s)
                    <option value="{{ $s->value }}">{{ $s->label() }}</option>
                @endforeach
            </select>
            @error('size') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        <div class="acoes">
            <button type="submit" wire:loading.attr="disabled"><x-icone nome="salvar" />Salvar etiqueta</button>
        </div>
    </form>
</section>

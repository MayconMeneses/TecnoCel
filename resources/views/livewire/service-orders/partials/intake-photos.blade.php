{{-- D-98: fotos do aparelho recebido, opcionais; entram uma por vez e vao para "Fotos do aparelho" da ordem. --}}
@php($maximo = \App\Domain\ServiceOrders\Attachments\AttachmentLimits::MAX_AT_INTAKE)
<fieldset data-fotos-recebimento>
    <legend>Fotos do aparelho recebido (opcional)</legend>
    @if ($photos !== [])
        <ul class="fotos">
            @foreach ($photos as $i => $foto)
                <li wire:key="recebimento-{{ $foto->getFilename() }}">
                    <img class="miniatura" src="{{ $foto->temporaryUrl() }}" alt="Foto {{ $i + 1 }} do aparelho recebido">
                    <button type="button" class="suave" wire:click="removePhoto({{ $i }})" aria-label="Retirar foto {{ $i + 1 }}"><x-icone nome="lixeira" />Retirar</button>
                </li>
            @endforeach
        </ul>
    @endif
    @if (count($photos) < $maximo)
        <p>
            <label for="intake-photo">{{ $photos === [] ? 'Adicionar foto' : 'Adicionar outra foto' }} ({{ count($photos) }} de {{ $maximo }})</label>
            <input id="intake-photo" type="file" wire:key="campo-foto-{{ $photoField }}" wire:model="photo" accept="image/jpeg,image/png,image/webp" aria-describedby="intake-photo-dica">
        </p>
    @else
        <p role="status">{{ $maximo }} de {{ $maximo }} fotos. Retire uma para trocar.</p>
    @endif
    <span wire:loading wire:target="photo" role="status">Enviando a foto…</span>
    @error('photo') <span class="erro" role="alert">{{ $message }}</span> @enderror
    <span class="dica" id="intake-photo-dica">Registre como o aparelho chegou: riscos, tela e lateral. No celular, dá para tirar a foto na hora ou escolher da galeria. JPEG, PNG ou WebP de até {{ \App\Domain\ServiceOrders\Attachments\AttachmentLimits::MAX_LABEL }} cada.</span>
</fieldset>

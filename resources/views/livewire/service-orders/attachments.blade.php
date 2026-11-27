<section class="cartao" aria-labelledby="titulo-fotos">
    <h2 id="titulo-fotos">Fotos do aparelho</h2>
    @if ($feedback !== '')
        <p class="aviso sucesso" role="status">{{ $feedback }}</p>
    @endif
    @if ($photos->isEmpty())
        <p>Nenhuma foto anexada.</p>
    @else
        <ul class="fotos" data-photos>
            @foreach ($photos as $item)
                @php($a = $item['model'])
                <li wire:key="foto-{{ $a->public_id }}">
                    <a href="{{ $item['url'] }}" target="_blank" rel="noopener noreferrer">
                        <img class="miniatura" src="{{ $item['url'] }}" width="{{ $a->width }}" height="{{ $a->height }}" loading="lazy"
                             alt="Foto {{ $loop->iteration }} do aparelho, enviada em {{ $a->created_at->timezone('America/Fortaleza')->format('d/m/Y H:i') }}">
                    </a>
                    @if ($canRemove)
                        <form wire:submit="remove('{{ $a->public_id }}')">
                            <label for="motivo-{{ $a->public_id }}">Motivo para remover a foto {{ $loop->iteration }}</label>
                            <input id="motivo-{{ $a->public_id }}" type="text" maxlength="200" wire:model="reasons.{{ $a->public_id }}" autocomplete="off">
                            @error('reasons.'.$a->public_id)
                                <p class="erro" role="alert">{{ $message }}</p>
                            @enderror
                            <button class="perigo" type="submit"><x-icone nome="lixeira" />Remover foto {{ $loop->iteration }}</button>
                        </form>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
    @if ($canUpload)
        <form wire:submit="save">
            <p>
                <label for="foto-os">Anexar foto (JPEG, PNG ou WebP, até {{ \App\Domain\ServiceOrders\Attachments\AttachmentLimits::MAX_LABEL }}; no máximo {{ $limit }} por ordem)</label>
                <input id="foto-os" type="file" wire:model="photo" accept="image/jpeg,image/png,image/webp">
            </p>
            @error('photo')
                <p class="erro" role="alert">{{ $message }}</p>
            @enderror
            <button type="submit" class="principal" wire:loading.attr="disabled" wire:target="photo,save">Anexar foto</button>
            <span wire:loading wire:target="photo,save" role="status">Enviando…</span>
        </form>
    @endif
</section>

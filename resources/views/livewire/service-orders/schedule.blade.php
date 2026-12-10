<div>
    @if ($can)
        <details class="mais-detalhes" wire:ignore.self data-extra="entrega">
            <summary>{{ $scheduled ? 'Remarcar a entrega' : 'Marcar a entrega' }}</summary>
            <form wire:submit="save">
                <div class="entrega-campos">
                    <p>
                        <label for="entrega-dia">Dia da entrega</label>
                        <input id="entrega-dia" type="date" wire:model="date">
                    </p>
                    <p>
                        <label for="entrega-hora">Hora da entrega (opcional)</label>
                        <input id="entrega-hora" type="time" wire:model="time" aria-describedby="entrega-dica">
                    </p>
                </div>
                @error('date') <p class="erro" role="alert">{{ $message }}</p> @enderror
                <p class="dica" id="entrega-dica">Com hora, o sistema avisa 60 minutos antes. Deixe o dia e a hora em branco para desmarcar.</p>
                <button type="submit"><x-icone nome="salvar" />Salvar entrega</button>
            </form>
        </details>
    @endif
</div>

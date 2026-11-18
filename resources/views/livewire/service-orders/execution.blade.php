<section class="cartao" aria-labelledby="titulo-andamento" data-execution>
    <h2 id="titulo-andamento">Andamento</h2>
    @if (session('execution_status'))
        <p class="aviso sucesso" role="status">{{ session('execution_status') }}</p>
    @endif
    @error('os') <p class="erro" role="alert">{{ $message }}</p> @enderror
    @error('transition') <p class="erro" role="alert">{{ $message }}</p> @enderror
    @error('requestKey') <p class="erro" role="alert">{{ $message }}</p> @enderror
    @if ($actions === [])
        <p>Nenhuma ação de andamento disponível para você nesta etapa.</p>
    @else
        @php($comMotivo = array_values(array_filter($actions, fn (array $a): bool => $a['reasonRequired'])))
        @if ($comMotivo !== [])
            <p>
                <label for="execution-reason">Motivo</label>
                <textarea id="execution-reason" rows="2" maxlength="500" wire:model="reason" aria-describedby="execution-reason-ajuda"></textarea>
                <span id="execution-reason-ajuda">Obrigatório para: {{ implode(', ', array_column($comMotivo, 'label')) }}.</span>
                @error('reason') <span class="erro" role="alert">{{ $message }}</span> @enderror
            </p>
        @endif
        <div class="acoes">
            @foreach ($actions as $a)
                <button type="button" wire:click="run('{{ $a['value'] }}')" @if ($a['confirm'] !== null) wire:confirm="{{ $a['confirm'] }}" @endif
                    wire:loading.attr="disabled" wire:target="run" data-action="{{ $a['value'] }}">{{ $a['label'] }}</button>
            @endforeach
        </div>
    @endif
</section>

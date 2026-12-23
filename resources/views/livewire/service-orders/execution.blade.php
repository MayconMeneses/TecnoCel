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
        <div class="acoes">
            @foreach ($actions as $a)
                <button type="button" wire:key="acao-{{ $a['value'] }}" wire:click="{{ $a['reasonRequired'] ? 'choose' : 'run' }}('{{ $a['value'] }}')"
                    @if ($a['reasonRequired']) aria-expanded="{{ $chosen === $a['value'] ? 'true' : 'false' }}" @elseif ($a['confirm'] !== null) wire:confirm="{{ $a['confirm'] }}" @endif
                    wire:loading.attr="disabled" wire:target="run,choose" data-action="{{ $a['value'] }}">{{ $a['label'] }}</button>
            @endforeach
        </div>
        {{-- D-105: o motivo so aparece depois de tocar em uma acao que exige motivo. --}}
        @foreach ($actions as $a)
            @if ($a['reasonRequired'] && $chosen === $a['value'])
                <form wire:submit="run('{{ $a['value'] }}')" wire:key="motivo-{{ $a['value'] }}" data-motivo>
                    <p>
                        <label for="execution-reason">Motivo</label>
                        <textarea id="execution-reason" rows="2" maxlength="500" wire:model="reason"></textarea>
                        @error('reason') <span class="erro" role="alert">{{ $message }}</span> @enderror
                    </p>
                    <button type="submit" class="principal" @if ($a['confirm'] !== null) wire:confirm="{{ $a['confirm'] }}" @endif
                        wire:loading.attr="disabled" wire:target="run"><x-icone nome="check" />Confirmar: {{ $a['label'] }}</button>
                </form>
            @endif
        @endforeach
    @endif
</section>

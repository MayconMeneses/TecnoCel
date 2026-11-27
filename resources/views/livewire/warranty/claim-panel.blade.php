<section class="cartao" aria-labelledby="titulo-reclamacao" data-warranty-claim>
    <h2 id="titulo-reclamacao">Retorno em garantia</h2>
    @foreach (['return_status', 'claim_status'] as $chave)
        @if (session($chave))
            <p class="aviso sucesso" role="status">{{ session($chave) }}</p>
        @endif
    @endforeach
    @error('os') <p class="erro" role="alert">{{ $message }}</p> @enderror
    @error('transition') <p class="erro" role="alert">{{ $message }}</p> @enderror
    @php($estados = ['within_term' => 'Dentro do prazo', 'expired' => 'Fora do prazo', 'pending_definition' => 'Pendente de definição (prazo legal aguarda parecer jurídico)'])
    <dl>
        <dt>Ordem original</dt>
        <dd><a href="{{ route('ordens.show', ['order' => $claim->original->public_id]) }}">{{ $claim->original->protocol() }}</a></dd>
        <dt>Reclamação registrada em</dt><dd>{{ $claim->complaint_at->timezone('America/Fortaleza')->format('d/m/Y H:i') }}</dd>
        @if ($claim->defect_noticed_at !== null)
            <dt>Defeito apareceu em</dt><dd>{{ $claim->defect_noticed_at->timezone('America/Fortaleza')->format('d/m/Y') }}</dd>
        @endif
        @if ($item !== null)
            <dt>Item reclamado</dt><dd>{{ $item }}</dd>
        @endif
        <dt>Prazo na reclamação</dt>
        <dd data-term-state>{{ $estados[$claim->term_state] ?? $claim->term_state }}{{ $claim->term_ends_on !== null ? ' (até '.$claim->term_ends_on->format('d/m/Y').')' : '' }}</dd>
        <dt>Cobertura</dt>
        @if ($claim->coverage === null)
            <dd data-coverage-pending>Pendente de decisão</dd>
        @else
            <dd data-coverage>{{ $claim->coverage->label() }}, por {{ $claim->decidedBy?->name }} em {{ $claim->decided_at?->timezone('America/Fortaleza')->format('d/m/Y H:i') }}. Motivo: {{ $claim->coverage_reason }}</dd>
        @endif
    </dl>
    @if ($canDecide)
        <form wire:submit="decide">
            <p>
                <label for="claim-coverage">Decisão</label>
                <select id="claim-coverage" wire:model="coverage">
                    <option value="">Escolha</option>
                    @foreach ($coverages as $c)
                        <option value="{{ $c->value }}">{{ $c->label() }}</option>
                    @endforeach
                </select>
                @error('coverage') <span class="erro" role="alert">{{ $message }}</span> @enderror
            </p>
            <p>
                <label for="claim-reason">Motivo da decisão</label>
                <textarea id="claim-reason" rows="2" maxlength="500" wire:model="coverageReason"></textarea>
                @error('coverageReason') <span class="erro" role="alert">{{ $message }}</span> @enderror
            </p>
            <button type="submit" wire:loading.attr="disabled" wire:target="decide" wire:confirm="Registrar a decisão de cobertura? Ela não pode ser mudada depois."><x-icone nome="check" />Registrar decisão</button>
        </form>
    @endif
    @if ($canStartRepair)
        <button type="button" class="principal" wire:click="startRepair" wire:loading.attr="disabled" wire:target="startRepair">Garantia coberta: iniciar conserto</button>
    @endif
</section>

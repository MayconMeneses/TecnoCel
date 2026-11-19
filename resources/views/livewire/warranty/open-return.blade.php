<section class="cartao" aria-labelledby="titulo-abrir-retorno" data-open-return>
    <h2 id="titulo-abrir-retorno">Abrir retorno em garantia</h2>
    <p>Cria uma nova ordem vinculada a esta, com o mesmo cliente e aparelho. A cobertura é decidida depois, no diagnóstico.</p>
    @error('creationKey') <p class="erro" role="alert">{{ $message }}</p> @enderror
    <form wire:submit="open">
        <p>
            <label for="return-defect">Defeito reclamado pelo cliente</label>
            <textarea id="return-defect" rows="3" maxlength="2000" wire:model="reportedDefect"></textarea>
            @error('reportedDefect') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        @if ($items->isNotEmpty())
            <p>
                <label for="return-item">Item do conserto reclamado (opcional)</label>
                <select id="return-item" wire:model="claimedItemId">
                    <option value="">Não informar</option>
                    @foreach ($items as $i)
                        <option value="{{ $i->id }}">{{ $i->description }}</option>
                    @endforeach
                </select>
                @error('claimedItemId') <span class="erro" role="alert">{{ $message }}</span> @enderror
            </p>
        @endif
        <p>
            <label for="return-noticed">Dia em que o defeito apareceu (opcional)</label>
            <input id="return-noticed" type="date" wire:model="defectNoticedDate">
            @error('defectNoticedDate') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        <p>
            <label for="return-condition">Condições físicas na chegada (opcional)</label>
            <input id="return-condition" type="text" maxlength="2000" wire:model="physicalCondition">
            @error('physicalCondition') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        <p>
            <label for="return-accessories">Acessórios recebidos (opcional)</label>
            <input id="return-accessories" type="text" maxlength="2000" wire:model="accessories">
            @error('accessories') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        <button type="submit" wire:loading.attr="disabled" wire:target="open">Abrir retorno em garantia</button>
    </form>
</section>

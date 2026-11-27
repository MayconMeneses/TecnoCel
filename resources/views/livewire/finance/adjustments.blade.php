<section class="cartao" aria-labelledby="titulo-ajustes" data-adjustments>
    <h2 id="titulo-ajustes">Ajustes de cobrança</h2>
    @if (session('adjustment_status'))
        <p class="aviso sucesso" role="status">{{ session('adjustment_status') }}</p>
    @endif
    @if ($adjustments->isEmpty())
        <p>Nenhum ajuste.</p>
    @else
        <ul class="lista-ajustes">
            @foreach ($adjustments as $a)
                <li wire:key="ajuste-{{ $a->id }}">
                    <strong>{{ $a->amount->isNegative() ? 'Abatimento' : 'Acréscimo' }}: {{ $a->amount->abs()->format() }}</strong>
                    <span>{{ $a->created_at->timezone('America/Fortaleza')->format('d/m/Y H:i') }} por {{ $a->createdBy?->name }}. Motivo: {{ $a->reason }}</span>
                </li>
            @endforeach
        </ul>
    @endif
    <form wire:submit="save">
        <p>
            <label for="adjustment-direction">Tipo de ajuste</label>
            <select id="adjustment-direction" wire:model="adjustmentDirection">
                <option value="">Escolha o tipo</option>
                <option value="discount">Abatimento (reduz o cobrado)</option>
                <option value="surcharge">Acréscimo (aumenta o cobrado)</option>
            </select>
            @error('adjustmentDirection') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        <p>
            <label for="adjustment-amount">Valor (R$)</label>
            <input id="adjustment-amount" type="text" inputmode="decimal" maxlength="14" wire:model="adjustmentAmount">
            @error('adjustmentAmount') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        <p>
            <label for="adjustment-reason">Motivo</label>
            <input id="adjustment-reason" type="text" maxlength="300" wire:model="adjustmentReason">
            @error('adjustmentReason') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        <button type="submit" wire:loading.attr="disabled" wire:target="save" wire:confirm="Registrar o ajuste? Ele não pode ser editado depois."><x-icone nome="check" />Registrar ajuste</button>
    </form>
</section>

{{-- Escolha do mes (trait PicksMonth). Recebe $month (Carbon do primeiro dia) e $id (prefixo do campo). --}}
@php($atual = now('America/Fortaleza')->format('Y-m'))
<div class="escolher-mes" data-escolher-mes>
    <button type="button" class="suave" wire:click="mudarMes(-1)">Mês anterior</button>
    <p>
        <label for="{{ $id }}">Mês</label>
        <input id="{{ $id }}" type="month" min="2020-01" max="{{ $atual }}" wire:model.live="mes">
    </p>
    @if ($month->format('Y-m') < $atual)
        <button type="button" class="suave" wire:click="mudarMes(1)">Próximo mês</button>
    @endif
</div>

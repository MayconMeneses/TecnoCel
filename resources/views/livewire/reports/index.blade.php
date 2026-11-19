<div>
    <h1>Relatórios</h1>
    <form wire:submit="$refresh" class="cartao" aria-label="Escolha do período">
        <fieldset>
            <legend>Tipo de relatório</legend>
            <label><input type="radio" wire:model.live="tipo" value="mes"> Mensal</label>
            <label><input type="radio" wire:model.live="tipo" value="ano"> Anual</label>
            <label><input type="radio" wire:model.live="tipo" value="periodo"> Por período</label>
        </fieldset>
        @if ($tipo === 'periodo')
            <p>
                <label for="de">Primeiro dia</label>
                <input id="de" type="date" wire:model="de" required>
            </p>
            <p>
                <label for="ate">Último dia</label>
                <input id="ate" type="date" wire:model="ate" required>
            </p>
        @else
            @if ($tipo === 'mes')
                <p>
                    <label for="mes">Mês</label>
                    <select id="mes" wire:model="mes">
                        @foreach (['Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'] as $i => $nome)
                            <option value="{{ $i + 1 }}">{{ $nome }}</option>
                        @endforeach
                    </select>
                </p>
            @endif
            <p>
                <label for="ano">Ano</label>
                <input id="ano" type="number" inputmode="numeric" min="2000" max="2999" wire:model="ano" required>
            </p>
        @endif
        <p class="acoes"><button type="submit" class="botao principal">Mostrar relatório</button></p>
    </form>

    @if ($erro !== '')
        <p class="erro" role="alert">{{ $erro }}</p>
    @else
        <h2 data-report-title>{{ $escolha->label() }}</h2>
        <p>Dias no fuso da loja (Fortaleza). Cada indicador usa a data do próprio fato: recebimento, conclusão, entrega ou pagamento.</p>
        @if ($canExport)
            <p><a class="botao" href="{{ route('relatorios.exportar', $escolha->query()) }}">Exportar CSV</a> (pede a senha de novo se a confirmação venceu)</p>
        @endif
        @include('livewire.reports.partials.orders', ['r' => $r])
        @include('livewire.reports.partials.finance', ['r' => $r])
        @include('livewire.reports.partials.services', ['r' => $r])
    @endif
</div>

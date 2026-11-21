@if ($movements->isEmpty())
    <p class="dica">Nenhum movimento ainda.</p>
@else
    <ul class="lancamentos" data-stock-history>
        @foreach ($movements as $m)
            <li wire:key="mov-{{ $m->id }}">
                <div class="lancamento-linha">
                    <span>{{ $m->type->label() }} <span class="dica">· {{ $m->occurred_at->timezone('America/Fortaleza')->format('d/m/Y H:i') }} por {{ $m->recordedBy?->name }}</span></span>
                    <strong class="estoque-saldo">{{ $m->quantity_delta > 0 ? '+' : '' }}{{ $m->quantity_delta }}</strong>
                </div>
                @if ($m->unit_cost)
                    <p class="dica">Custo: {{ $m->unit_cost->format() }} cada</p>
                @endif
                @if ($m->reason)
                    <p class="dica">Motivo: {{ $m->reason }}</p>
                @endif
                @if ($m->sale)
                    <p class="dica">Venda de {{ $m->sale->amount->format() }}</p>
                @endif
            </li>
        @endforeach
    </ul>
@endif

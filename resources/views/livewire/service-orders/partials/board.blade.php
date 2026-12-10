@php
    use App\Domain\ServiceOrders\Enums\ServiceOrderStatus as S;
    $titulos = ['pendentes' => 'Pendentes', 'conserto' => 'Em conserto', 'retirada' => 'Retirada'];
    $tom = fn (S $s): string => match ($s) {
        S::AwaitingApproval, S::AwaitingPart => 'espera',
        S::ReadyForPickup => 'pronto',
        default => 'trabalho',
    };
@endphp
{{-- D-47 e D-48: quadro das OS (as entregues ficam nos relatorios). No celular, abas; no computador, as tres lado a lado. --}}
<div class="quadro-abas" role="group" aria-label="Colunas do quadro">
    @foreach ($titulos as $chave => $titulo)
        <button type="button" wire:click="$set('coluna', '{{ $chave }}')" aria-pressed="{{ $coluna === $chave ? 'true' : 'false' }}">
            {{ $titulo }} <span class="quadro-total">{{ $board[$chave]['total'] }}</span>
        </button>
    @endforeach
</div>
<div class="quadro" data-quadro>
    @foreach ($titulos as $chave => $titulo)
        <section class="quadro-coluna {{ $coluna === $chave ? 'ativa' : '' }}" aria-labelledby="col-{{ $chave }}" data-coluna="{{ $chave }}">
            <h2 id="col-{{ $chave }}">{{ $titulo }} <span class="quadro-total">{{ $board[$chave]['total'] }}</span></h2>
            @if ($board[$chave]['cards'] === [])
                <p class="dica">Nenhuma OS aqui.</p>
            @endif
            <ul>
                @foreach ($board[$chave]['cards'] as $c)
                    @php($o = $c['order'])
                    <li wire:key="q-{{ $o->id }}" class="quadro-cartao @if ($c['overdue'] || $c['forgotten']) alerta @endif">
                        <a href="{{ route('ordens.show', ['order' => $o->public_id]) }}">
                            <strong>{{ $o->protocol() }}</strong>
                            <span>{{ $o->device_brand }} {{ $o->device_model }}</span>
                            <span class="dica">{{ $o->customer->name }}</span>
                        </a>
                        <p class="quadro-linha">
                            <span class="etiqueta" data-tom="{{ $tom($o->status) }}">{{ $o->status->label() }}</span>
                            <span @class(['quadro-dias', 'parado' => $c['stalled']])>{{ $c['days'] === 0 ? 'hoje' : 'há '.$c['days'].' '.($c['days'] === 1 ? 'dia' : 'dias') }}</span>
                        </p>
                        @if ($o->technician)
                            <p class="dica">Técnico: {{ $o->technician->name }}</p>
                        @endif
                        @if ($c['delivery'] !== null)
                            <p class="quadro-entrega" data-entrega-em="{{ $c['delivery']->toIso8601String() }}">Entrega: {{ \App\Domain\ServiceOrders\DeliverySlot::label($c['delivery']) }}</p>
                        @endif
                        @if ($c['overdue'])
                            <p class="quadro-aviso">Prazo vencido</p>
                        @endif
                        @if ($c['forgotten'])
                            <p class="quadro-aviso">Pronto há mais de 30 dias: avise o cliente</p>
                        @endif
                    </li>
                @endforeach
            </ul>
            @if ($board[$chave]['total'] > count($board[$chave]['cards']))
                <p><a href="{{ route('ordens.index', ['view' => 'lista']) }}">Ver todas na lista</a></p>
            @endif
        </section>
    @endforeach
</div>

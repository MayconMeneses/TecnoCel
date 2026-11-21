@php
    use App\Domain\ServiceOrders\Enums\ServiceOrderStatus as S;
    $titulos = ['pendentes' => 'Pendentes', 'conserto' => 'Em conserto', 'retirada' => 'Retirada', 'entregues' => 'Entregues (7 dias)'];
    $tom = fn (S $s): string => match ($s) {
        S::AwaitingApproval, S::AwaitingPart => 'espera',
        S::ReadyForPickup, S::Delivered => 'pronto',
        default => 'trabalho',
    };
@endphp
{{-- D-47: quadro das OS. No celular, abas mostram uma coluna por vez; no computador, as quatro lado a lado. --}}
<div class="quadro-abas" role="group" aria-label="Colunas do quadro">
    @foreach ($titulos as $chave => $titulo)
        <button type="button" wire:click="$set('coluna', '{{ $chave }}')" aria-pressed="{{ $coluna === $chave ? 'true' : 'false' }}">
            {{ $titulo }} <span class="quadro-total">{{ $board[$chave]['total'] }}</span>
        </button>
    @endforeach
</div>
<div class="quadro" data-quadro>
    @foreach ($titulos as $chave => $titulo)
        <section class="quadro-coluna {{ $coluna === $chave ? 'ativa' : '' }} {{ $chave === 'entregues' ? 'compacta' : '' }}" aria-labelledby="col-{{ $chave }}" data-coluna="{{ $chave }}">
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
                            @if ($chave !== 'entregues')
                                <span class="dica">{{ $o->customer->name }}</span>
                            @endif
                        </a>
                        @if ($chave !== 'entregues')
                            <p class="quadro-linha">
                                <span class="etiqueta" data-tom="{{ $tom($o->status) }}">{{ $o->status->label() }}</span>
                                <span @class(['quadro-dias', 'parado' => $c['stalled']])>{{ $c['days'] === 0 ? 'hoje' : 'há '.$c['days'].' '.($c['days'] === 1 ? 'dia' : 'dias') }}</span>
                            </p>
                            @if ($o->technician)
                                <p class="dica">Técnico: {{ $o->technician->name }}</p>
                            @endif
                            @if ($c['overdue'])
                                <p class="quadro-aviso">Prazo vencido</p>
                            @endif
                            @if ($c['forgotten'])
                                <p class="quadro-aviso">Pronto há mais de 30 dias: avise o cliente</p>
                            @endif
                        @else
                            <p class="dica">Entregue {{ $c['since']->timezone('America/Fortaleza')->format('d/m') }}</p>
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

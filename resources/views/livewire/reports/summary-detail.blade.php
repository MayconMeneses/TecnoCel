<div>
    <x-titulo icone="relatorios">{{ $tile->label() }}</x-titulo>
    <p><a href="{{ route('painel') }}">Voltar ao painel</a></p>

    <section class="cartao" aria-labelledby="titulo-detalhe">
        <header class="relatorio-cabeca">
            <h2 id="titulo-detalhe">{{ ucfirst($month->locale('pt_BR')->translatedFormat('F \d\e Y')) }}</h2>
            <p class="dica">{{ $tile->isCount() ? 'Quantidade' : 'Total' }}: <strong data-detalhe-total>{{ $tile->isCount() ? $rows->total() : $total->format() }}</strong></p>
        </header>
        <p class="dica">{{ $tile->explanation() }}@if ($tile === \App\Domain\Reports\SummaryTile::Receivable) @can('payment.record')<a href="{{ route('fiado.index') }}">Ver o fiado</a>@endcan @endif</p>
        @include('livewire.finance.partials.mes', ['id' => 'detalhe-mes'])
        @if ($rows->isEmpty())
            <p class="aviso" role="status">Nada neste mês.</p>
        @else
            <ul class="lancamentos" data-detalhe>
                @foreach ($rows as $n => $l)
                    @php($link = match ($l['target']) {
                        'ordem' => route('ordens.show', ['order' => $l['ref']]),
                        'venda' => route('vendas.index', ['mes' => $l['month'], 'venda' => $l['ref']]).'#venda-'.$l['ref'],
                        default => route('fiado.index', ['cliente' => $l['ref']]),
                    })
                    <li wire:key="detalhe-{{ $rows->currentPage() }}-{{ $n }}">
                        <a class="servico-linha" href="{{ $link }}">
                            <span class="lancamento-linha">
                                <span>{{ $l['title'] }}@if ($l['customer'] !== '') · {{ $l['customer'] }}@endif</span>
                                @if ($l['amount'])<strong>{{ $l['amount']->format() }}</strong>@endif
                            </span>
                            <span class="dica">{{ $l['kind'] }} · {{ \Carbon\CarbonImmutable::parse($l['when'])->timezone('America/Fortaleza')->format('d/m/Y H:i') }}@if ($l['method'] !== '') · {{ $l['method'] }}@endif @if ($l['person'] !== '') · {{ $l['person'] }}@endif</span>
                        </a>
                    </li>
                @endforeach
            </ul>
            @include('livewire.finance.partials.paginas', ['rows' => $rows])
        @endif
    </section>
</div>

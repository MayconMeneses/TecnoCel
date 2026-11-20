@php
    use App\Domain\Reports\MonthlyTrend;
    use App\Support\Ui\ReportCharts;
    $custos = $r->result->directCost->add($r->result->warrantyCost);
    $linhas = ['revenue' => ['Faturamento', $r->result->revenue], 'costs' => ['Custos (diretos + garantia)', $custos], 'result' => ['Resultado bruto', $r->result->grossResult]];
    $barras = ReportCharts::bars(array_map(fn ($l) => $l[1], $linhas), 460);
    $vazioPeriodo = $r->result->revenue->isZero() && $custos->isZero() && $r->result->grossResult->isZero();
    $vazioMeses = MonthlyTrend::isEmpty($tendencia);
    $g = ReportCharts::months($tendencia);
@endphp
<section class="cartao relatorio" aria-labelledby="rel-graf">
    <header class="relatorio-cabeca">
        <h3 id="rel-graf">Lucro e gastos</h3>
        <p class="dica">Resultado bruto = faturamento − custos das OS. Despesas gerais da loja (aluguel, salários) não entram.</p>
    </header>

    <h4>No período</h4>
    @if ($vazioPeriodo)
        <p class="aviso" role="status">Sem movimento no período.</p>
    @else
        <ul class="barras" aria-label="Faturamento, custos e resultado bruto do período" data-grafico="periodo">
            @foreach ($linhas as $chave => [$nome, $valor])
                <li>
                    <span class="barras-nome">{{ $nome }}</span>
                    <span class="barras-valor">{{ $valor->format() }}</span>
                    <svg class="barras-trilho" viewBox="0 0 460 12" preserveAspectRatio="none" aria-hidden="true"><rect class="grafico-{{ $chave }} {{ $barras[$chave]['negative'] ? 'grafico-negativo' : '' }}" x="0" y="0" width="{{ $barras[$chave]['width'] }}" height="12" rx="2"/></svg>
                </li>
            @endforeach
        </ul>
    @endif

    <h4>Últimos 12 meses até o fim do período</h4>
    @if ($vazioMeses)
        <p class="aviso" role="status">Sem movimento nesses 12 meses.</p>
    @else
        <ul class="grafico-legenda" aria-hidden="true">
            <li><span class="legenda-revenue"></span>Faturamento</li>
            <li><span class="legenda-costs"></span>Custos</li>
            <li><span class="legenda-result"></span>Resultado bruto</li>
        </ul>
        <svg class="grafico" viewBox="0 0 {{ ReportCharts::LARGURA }} {{ ReportCharts::ALTURA }}" role="img" aria-label="Faturamento, custos e resultado bruto de {{ $tendencia[0]['title'] }} a {{ $tendencia[count($tendencia) - 1]['title'] }}; valores na tabela abaixo" data-grafico="meses">
            <line class="grafico-zero" x1="0" x2="{{ ReportCharts::LARGURA }}" y1="{{ $g['zero'] }}" y2="{{ $g['zero'] }}"/>
            @foreach ($g['groups'] as $i => $m)
                <rect class="grafico-revenue" x="{{ $m['cx'] - 22 }}" y="{{ $m['revenue']['y'] }}" width="20" height="{{ $m['revenue']['h'] }}" rx="2"><title>{{ $m['title'] }} · faturamento {{ $tendencia[$i]['revenue']->format() }}</title></rect>
                <rect class="grafico-costs" x="{{ $m['cx'] + 2 }}" y="{{ $m['costs']['y'] }}" width="20" height="{{ $m['costs']['h'] }}" rx="2"><title>{{ $m['title'] }} · custos {{ $tendencia[$i]['costs']->format() }}</title></rect>
                <text class="grafico-mes" x="{{ $m['cx'] }}" y="242" text-anchor="middle">{{ $m['label'] }}</text>
            @endforeach
            <polyline class="grafico-linha" points="{{ $g['line'] }}"/>
            @foreach ($g['groups'] as $i => $m)
                <circle class="grafico-ponto {{ $tendencia[$i]['result']->isNegative() ? 'grafico-negativo' : '' }}" cx="{{ $m['cx'] }}" cy="{{ $m['result'] }}" r="4"><title>{{ $m['title'] }} · resultado bruto {{ $tendencia[$i]['result']->format() }}</title></circle>
            @endforeach
        </svg>
        <details class="grafico-numeros">
            <summary>Ver os números mês a mês</summary>
            <div class="tabela-rolagem">
                <table class="tabela">
                    <thead><tr><th scope="col">Mês</th><th scope="col" class="num">Faturamento</th><th scope="col" class="num">Custos</th><th scope="col" class="num">Resultado bruto</th></tr></thead>
                    <tbody>
                        @foreach ($tendencia as $m)
                            <tr wire:key="tend-{{ $m['title'] }}"><td>{{ $m['title'] }}</td><td class="num">{{ $m['revenue']->format() }}</td><td class="num">{{ $m['costs']->format() }}</td><td class="num">{{ $m['result']->format() }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </details>
    @endif
</section>

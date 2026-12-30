@extends('layouts.app')
@section('titulo', 'Painel')
@section('icone', 'painel')
{{-- Ordem pedida pelo dono: cartao da loja no topo, depois o titulo Painel, o Bem-vindo e o resto. --}}
@section('antes-do-titulo')
    <section class="painel-loja" aria-label="Loja">
        <span class="painel-loja-icone"><x-icone nome="loja" /></span>
        <p><strong>{{ $nomeDaLoja ?? $produto }}</strong>
            <span>Assistência técnica e vendas da loja, tudo em um lugar.</span></p>
    </section>
@endsection
@section('ao-lado-do-titulo')
    @if ($fechamento)
        {{-- D-68: lembrete de fechamento do mes, a partir do dia 1, ate a pessoa fechar no "x". --}}
        <aside class="lembrete-fechamento" role="note" aria-label="Lembrete de fechamento do mês" data-lembrete-fechamento>
            <span class="lembrete-icone"><x-icone nome="relatorios" /></span>
            <p><strong>Fechamento do mês</strong>
                <span>Confira as informações de {{ mb_strtolower($fechamento['mes']) }}.</span>
                <a href="{{ route('relatorios.index', ['ano' => $fechamento['ano'], 'mes' => $fechamento['numero']]) }}">Ver o relatório</a></p>
            <form method="POST" action="{{ route('painel.fechamento.fechar') }}">
                @csrf
                <button type="submit" class="fantasma lembrete-fechar" aria-label="Fechar o lembrete de fechamento do mês"><svg class="icone" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6 6 18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></button>
            </form>
        </aside>
    @endif
@endsection
@section('conteudo')
    @if ($fiado !== [])
        {{-- D-72: fiado com 30 dias ou mais sem quitar; o "x" fecha ate o proximo aviso (15 dias). --}}
        <section class="cartao lembrete-fiado" aria-labelledby="titulo-lembrete-fiado" data-lembrete-fiado>
            <h2 id="titulo-lembrete-fiado"><x-icone nome="fiado" />Fiado sem pagamento há 30 dias ou mais</h2>
            <ul class="lancamentos">
                @foreach ($fiado as $f)
                    <li class="lancamento-linha" data-lembrete-fiado-item>
                        <span><strong>{{ $f['customer'] }}</strong> deve {{ $f['balance']->format() }} há {{ $f['days'] }} dias <span class="dica">· {{ $f['what'] }}</span>
                            <a href="{{ route('fiado.index', ['cliente' => $f['customerId']]) }}">Ver no fiado</a></span>
                        <form method="POST" action="{{ route('painel.fiado.fechar') }}">
                            @csrf
                            <input type="hidden" name="key" value="{{ $f['key'] }}">
                            <button type="submit" class="fantasma lembrete-fechar" aria-label="Fechar o aviso de fiado de {{ $f['customer'] }}"><svg class="icone" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6 6 18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></button>
                        </form>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
    {{-- Abertura do painel: saudacao pela hora da loja, a acao principal em destaque e os atalhos. --}}
    @php($hora = (int) now(\App\Domain\Reports\Period::TIMEZONE)->format('G'))
    @php($nome = trim((string) preg_replace('/\s+/u', ' ', auth()->user()->name)))
    <div class="painel-saudacao">
        <span class="painel-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($nome, 0, 1)) }}</span>
        <p><span class="painel-hora">{{ $hora >= 5 && $hora < 12 ? 'Bom dia' : ($hora >= 12 && $hora < 18 ? 'Boa tarde' : 'Boa noite') }},</span>
            <strong>Bem-vindo, <span data-nome-usuario>{{ $nome }}</span></strong></p>
    </div>

    @canany(['service_order.create', 'sale.record'])
        <section class="painel-secao" aria-labelledby="titulo-principais" data-painel-principais>
            <h2 id="titulo-principais">Ações principais</h2>
            <div class="acoes-principais">
                @can('service_order.create')
                    <a class="acao-principal" href="{{ route('ordens.nova') }}"><span class="acao-icone"><x-icone nome="ordens" /></span>
                        <span><strong>Abrir ordem de serviço</strong><span>Receber um aparelho para conserto</span></span></a>
                @endcan
                @can('sale.record')
                    <a class="acao-principal" href="{{ route('vendas.index') }}" data-tom="ok"><span class="acao-icone"><x-icone nome="vendas" /></span>
                        <span><strong>Nova venda</strong><span>Registrar uma venda no balcão</span></span></a>
                @endcan
            </div>
        </section>
    @endcanany

    <section class="painel-secao" aria-labelledby="titulo-acoes" data-painel-acoes>
        <h2 id="titulo-acoes">Acesso rápido</h2>
        <div class="atalhos">
            @if ($fluxo !== null)
                <a class="atalho" href="{{ route('ordens.index') }}"><span class="atalho-icone"><x-icone nome="ordens" /></span>Ver ordens de serviço</a>
            @endif
            @can('customers.manage')
                <a class="atalho" href="{{ route('clientes.novo') }}" data-tom="sinal"><span class="atalho-icone"><x-icone nome="cliente-novo" /></span>Cadastrar cliente</a>
            @endcan
            @can('stock.view')
                <a class="atalho" href="{{ route('estoque.index') }}" data-tom="sinal"><span class="atalho-icone"><x-icone nome="estoque" /></span>Peças e aparelhos</a>
            @endcan
            @can('expense.record')
                <a class="atalho" href="{{ route('despesas.index') }}" data-tom="atencao"><span class="atalho-icone"><x-icone nome="despesas" /></span>Registrar despesa</a>
            @endcan
            @can('report.view')
                <a class="atalho" href="{{ route('relatorios.index') }}" data-tom="ok"><span class="atalho-icone"><x-icone nome="relatorios" /></span>Relatórios</a>
            @endcan
        </div>
    </section>

    @if ($fluxo !== null)
        <section class="painel-secao" aria-labelledby="titulo-fluxo" data-painel-fluxo>
            <h2 id="titulo-fluxo">Ordens em andamento</h2>
            <p class="dica">Do recebimento à retirada. Toque numa etapa para ver as ordens dela.</p>
            <ol class="fluxo">
                @foreach ($fluxo['etapas'] as $etapa)
                    <li>
                        <a class="etapa" href="{{ route('ordens.index', ['status' => $etapa['etapa']->value]) }}" data-etapa="{{ $etapa['etapa']->value }}">
                            <span class="etapa-numero">{{ $etapa['total'] }}</span>
                            <span class="etapa-nome">{{ $etapa['etapa']->label() }}</span>
                        </a>
                    </li>
                @endforeach
            </ol>
            @if ($fluxo['sem_tecnico'] !== null)
                <p><a class="botao" href="{{ route('ordens.index', ['assignment' => 'none']) }}" data-sem-tecnico>Sem técnico (fila de atribuição): {{ $fluxo['sem_tecnico'] }}</a></p>
            @endif
        </section>
    @endif

    @if ($mes !== null)
        @php($r = $mes['relatorio'])
        @php($abrir = fn (\App\Domain\Reports\SummaryTile $q): string => route('resumo.detalhe', ['quadro' => $q->value, 'mes' => $mes['mes']]))
        <section class="cartao painel-secao" aria-labelledby="titulo-mes" data-painel-mes>
            <h2 id="titulo-mes">Resumo de {{ $mes['titulo'] }}</h2>
            <dl class="resumo resumo-abre">
                <div><dt><a href="{{ $abrir(\App\Domain\Reports\SummaryTile::Received) }}">Aparelhos recebidos</a></dt><dd data-mes="received">{{ $r->counts['received'] }}</dd></div>
                <div><dt><a href="{{ $abrir(\App\Domain\Reports\SummaryTile::Completed) }}">Consertos concluídos</a></dt><dd data-mes="completed">{{ $r->counts['completed'] }}</dd></div>
                <div><dt><a href="{{ $abrir(\App\Domain\Reports\SummaryTile::Delivered) }}">Aparelhos entregues</a></dt><dd data-mes="delivered">{{ $r->counts['delivered'] }}</dd></div>
                <div><dt><a href="{{ $abrir(\App\Domain\Reports\SummaryTile::Revenue) }}">Faturamento (recebido)</a></dt><dd data-mes="revenue">{{ $r->result->revenue->format() }}</dd></div>
                {{-- Vendas no balcao (D-42) e a soma com as OS, os mesmos numeros do relatorio do mes. --}}
                <div><dt><a href="{{ $abrir(\App\Domain\Reports\SummaryTile::Sales) }}">Vendas no balcão (pago na hora)</a></dt><dd data-mes="sales">{{ $r->operations->sales->format() }}</dd></div>
                <div><dt><a href="{{ $abrir(\App\Domain\Reports\SummaryTile::CreditReceived) }}">Recebido de fiado</a></dt><dd data-mes="credit_received">{{ $r->operations->creditReceived->format() }}</dd></div>
                <div><dt><a href="{{ $abrir(\App\Domain\Reports\SummaryTile::TotalRevenue) }}">Receita total (OS e vendas)</a></dt><dd data-mes="total_revenue">{{ $r->operations->totalRevenue->format() }}</dd></div>
                <div><dt><a href="{{ $abrir(\App\Domain\Reports\SummaryTile::Receivable) }}">A receber no fim do mês</a></dt><dd data-mes="receivable">{{ $r->receivable->format() }}</dd></div>
            </dl>
            <p class="dica">Toque num quadro para ver o que forma o número. Faturamento é o que as ordens de serviço receberam de fato, menos estornos; as vendas no balcão entram na receita total. Detalhes em Relatórios.</p>
        </section>
    @endif
    {{-- D-69: como instalar no computador (o navegador oferece "Instalar" pelo manifesto). --}}
    <details class="cartao instalar-app" data-instalar-app>
        <summary>Instalar o {{ $produto }} no computador</summary>
        <p>No Google Chrome ou no Microsoft Edge, clique no ícone de instalar no fim da barra de endereço (um monitor com uma seta) e confirme em "Instalar". O sistema ganha um ícone na área de trabalho e abre numa janela própria. Ele continua precisando de internet e atualiza sozinho.</p>
    </details>
@endsection

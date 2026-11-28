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
@section('conteudo')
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
        <section class="cartao painel-secao" aria-labelledby="titulo-mes" data-painel-mes>
            <h2 id="titulo-mes">Resumo de {{ $mes['titulo'] }}</h2>
            <dl class="resumo">
                <div><dt>Aparelhos recebidos</dt><dd data-mes="received">{{ $r->counts['received'] }}</dd></div>
                <div><dt>Consertos concluídos</dt><dd data-mes="completed">{{ $r->counts['completed'] }}</dd></div>
                <div><dt>Aparelhos entregues</dt><dd data-mes="delivered">{{ $r->counts['delivered'] }}</dd></div>
                <div><dt>Faturamento (recebido)</dt><dd data-mes="revenue">{{ $r->result->revenue->format() }}</dd></div>
                {{-- Vendas no balcao (D-42) e a soma com as OS, os mesmos numeros do relatorio do mes. --}}
                <div><dt>Vendas no balcão</dt><dd data-mes="sales">{{ $r->operations->sales->format() }}</dd></div>
                <div><dt>Receita total (OS e vendas)</dt><dd data-mes="total_revenue">{{ $r->operations->totalRevenue->format() }}</dd></div>
                <div><dt>A receber no fim do mês</dt><dd data-mes="receivable">{{ $r->receivable->format() }}</dd></div>
            </dl>
            <p class="dica">Faturamento é o que as ordens de serviço receberam de fato, menos estornos; as vendas no balcão entram na receita total. Detalhes em Relatórios.</p>
        </section>
    @endif
@endsection

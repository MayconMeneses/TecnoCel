@extends('layouts.app')
@section('titulo', 'Painel')
@section('conteudo')
    <p class="painel-saudacao">Olá, {{ auth()->user()->name }}. Aqui está o andamento da loja.</p>

    <section class="painel-secao" aria-labelledby="titulo-acoes" data-painel-acoes>
        <h2 id="titulo-acoes">Ações rápidas</h2>
        <div class="acoes">
            @can('service_order.create')
                <a class="botao principal" href="{{ route('ordens.nova') }}">Abrir ordem de serviço</a>
            @endcan
            @can('customers.manage')
                <a class="botao" href="{{ route('clientes.novo') }}">Cadastrar cliente</a>
            @endcan
            @if ($fluxo !== null)
                <a class="botao" href="{{ route('ordens.index') }}">Ver ordens de serviço</a>
            @endif
            @can('report.view')
                <a class="botao" href="{{ route('relatorios.index') }}">Relatórios</a>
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

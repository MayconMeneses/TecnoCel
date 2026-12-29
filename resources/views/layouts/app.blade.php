<!DOCTYPE html>
<html lang="pt-BR" @if ($tema) data-tema="{{ $tema }}" @endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="app-version" content="{{ $versao }}">
    @php($tituloDaAba = isset($title) ? $title : $__env->yieldContent('titulo', $produto))
    <title>{{ $tituloDaAba === $produto ? $produto : $tituloDaAba.' · '.$produto }}</title>
    {{-- Icone da aba com o simbolo da logomarca (D-36): SVG para navegadores atuais, ICO de reserva e icone de atalho. --}}
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="16x16 32x32 48x48">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    {{-- D-69: instalar pelo navegador (Chrome e Edge: icone na area de trabalho e janela propria). --}}
    <link rel="manifest" href="{{ route('manifesto') }}">
    <meta name="theme-color" content="#0a1426">
    @if ($aberturaDoLayout ?? false)
        <link rel="preload" as="image" href="{{ asset('brand/abertura/marca-acesa.webp') }}" fetchpriority="high">
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
{{-- D-90: login, codigo de 2 fatores e troca de senha marcam @section('entrada'): imagem da marca e cartao, sem a barra. --}}
@php($entrada = $__env->hasSection('entrada'))
<body @class(['com-menu' => $usuarioDoLayout && ! $entrada, 'tela-entrada' => $entrada])>
    @if ($aberturaDoLayout ?? false)
        @include('layouts.partes.abertura')
    @elseif ($usuarioDoLayout && ! $entrada && ! $usuarioDoLayout->isSupport())
        {{-- D-103: aplicativo instalado aberto com a sessao ativa; abertura-app.js decide se mostra. --}}
        <template id="molde-abertura">@include('layouts.partes.abertura', ['molde' => true])</template>
        <script src="{{ asset('js/abertura-app.js') }}?v={{ $versao }}"></script>
    @endif
    <a class="pular" href="#conteudo">Pular para o conteúdo</a>
    @if ($suporteDoLayout)
        <div class="faixa-suporte" role="status">
            <strong>Suporte {{ $produto }} ativo</strong>
            <span>{{ $suporteDoLayout->adminEmail }} · {{ $suporteDoLayout->canWrite() ? 'alteração liberada pelo painel' : 'somente leitura' }}</span>
            <form method="POST" action="{{ route('suporte.sair') }}">
                @csrf
                <button type="submit"><x-icone nome="sair" />Sair do suporte</button>
            </form>
        </div>
    @endif
    {{-- D-85: o administrador ve quando o suporte esta conectado; o botao abre a tela de liberacao. --}}
    @if ($faixaSuporteAdmin)
        <div class="faixa-suporte faixa-suporte-admin" role="status" data-suporte-admin data-url="{{ route('suporte.status') }}" @if ($suporteConectado === null) hidden @endif>
            <p><strong>O suporte do {{ $produto }} está conectado</strong> <span data-suporte-email>{{ $suporteConectado['email'] ?? '' }}</span></p>
            <a href="{{ route('suporte.liberar') }}" class="botao"><x-icone nome="seguranca" />Ver e liberar áreas</a>
        </div>
    @endif
    {{-- D-77: aviso de entrega com hora marcada (aviso-entrega.js), em todas as telas de quem ve ordens. --}}
    {{-- D-86: loja bloqueada por falta de pagamento (todos) ou mensalidade em atraso, dentro do prazo (quem paga). --}}
    @if ($cobrancaDoLayout)
        <div class="faixa-cobranca {{ $cobrancaDoLayout['bloqueada'] ? 'faixa-cobranca-bloqueada' : '' }}" role="{{ $cobrancaDoLayout['bloqueada'] ? 'alert' : 'status' }}" data-faixa-cobranca>
            <p>
                @if ($cobrancaDoLayout['bloqueada'])
                    <strong>{{ $cobrancaDoLayout['cancelada'] ? 'Mensalidade cancelada: loja bloqueada.' : 'Loja bloqueada por falta de pagamento.' }}</strong>
                    {{ $cobrancaDoLayout['paga'] ? 'As ordens de serviço continuam abertas só para consulta.' : 'As ordens de serviço continuam abertas só para consulta. Fale com o administrador da loja.' }}
                @else
                    <strong>Mensalidade em atraso.</strong> Pague até {{ $cobrancaDoLayout['prazo'] }} para a loja não ser bloqueada.
                @endif
            </p>
            @if ($cobrancaDoLayout['paga'] && ! request()->routeIs('mensalidade'))
                <a href="{{ route('mensalidade') }}" class="botao"><x-icone nome="cartao" />Ver sua mensalidade</a>
            @endif
        </div>
    @endif
    @if ($usuarioDoLayout && ! $usuarioDoLayout->password_must_change && $usuarioDoLayout->can('viewAny', \App\Domain\ServiceOrders\Models\ServiceOrder::class))
        <section class="aviso-entrega" data-aviso-entrega data-url="{{ route('ordens.entregas') }}" data-ordens="{{ route('ordens.index') }}" data-usuario="{{ substr(hash('sha256', 'aviso-entrega|'.$usuarioDoLayout->id), 0, 12) }}" aria-label="Entregas próximas" hidden></section>
        <div class="sr-only" aria-live="assertive" data-aviso-entrega-voz></div>
    @endif
    <div role="status" aria-live="polite">
        <div class="aviso-versao" data-aviso-versao hidden>
            <span>Nova versão do {{ $produto }} disponível</span>
            <button type="button" class="principal" data-atualizar-agora>Atualizar agora</button>
        </div>
    </div>
    @unless ($entrada)
    <header class="topo">
        <div class="topo-faixa">
            <div class="topo-identidade">
                {{-- Com logomarca, o nome do produto e da loja sai da tela (pedido do dono) e fica so para leitor de tela. --}}
                <div @class(['sr-only' => $logo])>
                    <span class="topo-marca">{{ $produto }}</span>
                    @if ($nomeDaLoja)
                        <span class="topo-loja"> · {{ $nomeDaLoja }}</span>
                    @endif
                </div>
                @if ($logo)
                    <img @class(['topo-logo', 'topo-logo-loja' => $logoDaLoja]) src="{{ $logo }}" alt="{{ $logoAlt }}" height="40" @unless ($logoDaLoja) width="175" @endunless data-logo @if ($logoDaLoja) data-logo-loja @endif>
                @endif
            </div>
            {{-- D-102: no celular o menu comeca recolhido; este botao abre e fecha (menu.js). No resto ele nao aparece. --}}
            @if ($usuarioDoLayout && ! $usuarioDoLayout->password_must_change)
                <button type="button" class="menu-alternar" data-menu-toggle aria-controls="menu-principal" aria-expanded="false"><x-icone nome="menu" />Menu</button>
            @endif
            @php($rotuloTema = $tema === 'escuro' ? 'Ativar modo claro' : 'Ativar modo escuro')
            <button type="button" id="tema-alternar" class="tema-alternar" data-tema-alternar aria-pressed="{{ $tema === 'escuro' ? 'true' : 'false' }}" aria-label="{{ $rotuloTema }}" title="{{ $rotuloTema }}">
                <svg class="icone-lua" viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false"><path d="M20.5 14.5A8.5 8.5 0 1 1 9.5 3.5a7 7 0 0 0 11 11Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
                <svg class="icone-sol" viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="4.25" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M12 2.5v2.25M12 19.25v2.25M2.5 12h2.25M19.25 12h2.25M5.3 5.3l1.6 1.6M17.1 17.1l1.6 1.6M5.3 18.7l1.6-1.6M17.1 6.9l1.6-1.6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
            </button>
        </div>
        @if ($usuarioDoLayout)
            <nav id="menu-principal" @class(['menu-principal', 'menu-recolhivel' => ! $usuarioDoLayout->password_must_change]) aria-label="Principal">
                <ul>
                    @if (! $usuarioDoLayout->password_must_change)
                        @unless ($cobrancaDoLayout['bloqueada'] ?? false)
                            <li><a href="{{ route('painel') }}" @if (request()->routeIs('painel')) aria-current="page" @endif><x-icone nome="painel" />Painel</a></li>
                        @endunless
                        @can('users.view')
                            <li><a href="{{ route('usuarios.index') }}" @if (request()->routeIs('usuarios.*')) aria-current="page" @endif><x-icone nome="usuarios" />Usuários</a></li>
                        @endcan
                        @can('customers.view')
                            <li><a href="{{ route('clientes.index') }}" @if (request()->routeIs('clientes.*')) aria-current="page" @endif><x-icone nome="clientes" />Clientes</a></li>
                        @endcan
                        @can('viewAny', \App\Domain\ServiceOrders\Models\ServiceOrder::class)
                            <li><a href="{{ route('ordens.index') }}" @if (request()->routeIs('ordens.*')) aria-current="page" @endif><x-icone nome="ordens" />Ordens de serviço</a></li>
                        @endcan
                        @can('warranty.view')
                            <li><a href="{{ route('garantias.index') }}" @if (request()->routeIs('garantias.*')) aria-current="page" @endif><x-icone nome="garantia" />Garantias</a></li>
                        @endcan
                        @can('sale.record')
                            <li><a href="{{ route('vendas.index') }}" @if (request()->routeIs('vendas.*')) aria-current="page" @endif><x-icone nome="vendas" />Vendas</a></li>
                        @endcan
                        @can('stock.view')
                            <li><a href="{{ route('estoque.index') }}" @if (request()->routeIs('estoque.*')) aria-current="page" @endif><x-icone nome="estoque" />Estoque</a></li>
                        @endcan
                        @can('payment.record')
                            <li><a href="{{ route('fiado.index') }}" @if (request()->routeIs('fiado.*')) aria-current="page" @endif><x-icone nome="fiado" />Fiado</a></li>
                        @endcan
                        @can('expense.record')
                            <li><a href="{{ route('despesas.index') }}" @if (request()->routeIs('despesas.*')) aria-current="page" @endif><x-icone nome="despesas" />Despesas</a></li>
                        @endcan
                        @can('report.view')
                            <li><a href="{{ route('relatorios.index') }}" @if (request()->routeIs('relatorios.*')) aria-current="page" @endif><x-icone nome="relatorios" />Relatórios</a></li>
                        @endcan
                        @can('security_event.view')
                            <li><a href="{{ route('auditoria.index') }}" @if (request()->routeIs('auditoria.*')) aria-current="page" @endif><x-icone nome="auditoria" />Auditoria</a></li>
                        @endcan
                        @can('store.settings.manage')
                            <li><a href="{{ route('loja.dados') }}" @if (request()->routeIs('loja.dados')) aria-current="page" @endif><x-icone nome="loja" />Dados da loja</a></li>
                            <li><a href="{{ route('loja.pagamentos') }}" @if (request()->routeIs('loja.pagamentos')) aria-current="page" @endif><x-icone nome="cartao" />Pagamentos</a></li>
                        @endcan
                        @can('billing.view')
                            <li><a href="{{ route('mensalidade') }}" @if (request()->routeIs('mensalidade')) aria-current="page" @endif><x-icone nome="cartao" />Sua mensalidade</a></li>
                        @endcan
                        @unless ($usuarioDoLayout->isSupport())
                            <li><a href="{{ route('conta.seguranca') }}" @if (request()->routeIs('conta.seguranca')) aria-current="page" @endif><x-icone nome="seguranca" />Segurança da conta</a></li>
                        @endunless
                    @endif
                    <li>
                        <form method="POST" action="{{ $usuarioDoLayout->isSupport() ? route('suporte.sair') : route('logout') }}">
                            @csrf
                            <button type="submit" class="menu-sair"><x-icone nome="sair" />Sair</button>
                        </form>
                    </li>
                </ul>
            </nav>
        @endif
    </header>
    @endunless
    @can('printer.configure')
        <div class="posto-impressao" data-posto-impressao data-token="{{ csrf_token() }}" role="status" hidden>
            <span data-posto-texto></span>
            <button type="button" class="suave" data-posto-religar hidden>Ligar de novo</button>
            <button type="button" class="suave" data-posto-esquecer>Não imprimir aqui</button>
        </div>
    @endcan
    <main id="conteudo" class="conteudo" tabindex="-1">
        @if ($entrada)
            <img class="entrada-marca" src="{{ asset('brand/marca-completa.webp') }}" alt="{{ $produto }}, sistema de gestão" width="490" height="272">
        @endif
        @if (session('status') && ! in_array(session('status'), ['two-factor-authentication-enabled', 'two-factor-authentication-confirmed', 'two-factor-authentication-disabled', 'recovery-codes-generated'], true))
            <p class="aviso sucesso" role="status">{{ session('status') }}</p>
        @endif
        @if (session('erro'))
            <p class="aviso erro" role="alert">{{ session('erro') }}</p>
        @endif
        @isset($slot)
            {{ $slot }}
        @else
            {{-- Conteudo que vem antes do titulo da tela (o cartao da loja no painel, pedido do dono). --}}
            @yield('antes-do-titulo')
            @hasSection('icone')
                {{-- D-68: o que a tela quiser ao lado do titulo (o lembrete de fechamento do mes no painel). --}}
                <div class="titulo-linha">
                    <x-titulo :icone="trim($__env->yieldContent('icone'))">@yield('titulo')</x-titulo>
                    @yield('ao-lado-do-titulo')
                </div>
            @else
                <h1>@yield('titulo')</h1>
            @endif
            @yield('conteudo')
        @endisset
    </main>
</body>
</html>

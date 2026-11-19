<!DOCTYPE html>
<html lang="pt-BR" @if ($tema) data-tema="{{ $tema }}" @endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="app-version" content="{{ $versao }}">
    <title>{{ isset($title) ? $title : $__env->yieldContent('titulo', $produto) }} · {{ $produto }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <a class="pular" href="#conteudo">Pular para o conteúdo</a>
    <div role="status" aria-live="polite">
        <div class="aviso-versao" data-aviso-versao hidden>
            <span>Nova versão do {{ $produto }} disponível</span>
            <button type="button" class="principal" data-atualizar-agora>Atualizar agora</button>
        </div>
    </div>
    <header class="topo">
        <div class="topo-faixa">
            <div>
                <span class="topo-marca">{{ $produto }}</span>
                @if ($nomeDaLoja)
                    <span class="topo-loja"> · {{ $nomeDaLoja }}</span>
                @endif
            </div>
            <button type="button" class="tema-alternar" data-tema-alternar aria-pressed="{{ $tema === 'escuro' ? 'true' : 'false' }}">{{ $tema === 'escuro' ? 'Modo claro' : 'Modo escuro' }}</button>
        </div>
        @if ($usuarioDoLayout)
            <nav id="menu-principal" class="menu-principal" aria-label="Principal">
                <ul>
                    @if (! $usuarioDoLayout->password_must_change)
                        <li><a href="{{ route('painel') }}" @if (request()->routeIs('painel')) aria-current="page" @endif>Painel</a></li>
                        @can('users.view')
                            <li><a href="{{ route('usuarios.index') }}" @if (request()->routeIs('usuarios.*')) aria-current="page" @endif>Usuários</a></li>
                        @endcan
                        @can('customers.view')
                            <li><a href="{{ route('clientes.index') }}" @if (request()->routeIs('clientes.*')) aria-current="page" @endif>Clientes</a></li>
                        @endcan
                        @can('viewAny', \App\Domain\ServiceOrders\Models\ServiceOrder::class)
                            <li><a href="{{ route('ordens.index') }}" @if (request()->routeIs('ordens.*')) aria-current="page" @endif>Ordens de serviço</a></li>
                        @endcan
                        @can('report.view')
                            <li><a href="{{ route('relatorios.index') }}" @if (request()->routeIs('relatorios.*')) aria-current="page" @endif>Relatórios</a></li>
                        @endcan
                        @can('store.settings.manage')
                            <li><a href="{{ route('loja.dados') }}" @if (request()->routeIs('loja.*')) aria-current="page" @endif>Dados da loja</a></li>
                        @endcan
                        <li><a href="{{ route('conta.seguranca') }}" @if (request()->routeIs('conta.seguranca')) aria-current="page" @endif>Segurança da conta</a></li>
                    @endif
                    <li>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit">Sair</button>
                        </form>
                    </li>
                </ul>
            </nav>
        @endif
    </header>
    <main id="conteudo" class="conteudo" tabindex="-1">
        @if (session('status') && ! in_array(session('status'), ['two-factor-authentication-enabled', 'two-factor-authentication-confirmed', 'two-factor-authentication-disabled', 'recovery-codes-generated'], true))
            <p class="aviso sucesso" role="status">{{ session('status') }}</p>
        @endif
        @if (session('erro'))
            <p class="aviso erro" role="alert">{{ session('erro') }}</p>
        @endif
        @isset($slot)
            {{ $slot }}
        @else
            <h1>@yield('titulo')</h1>
            @yield('conteudo')
        @endisset
    </main>
</body>
</html>

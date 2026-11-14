<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title ?? 'Usuários' }} · {{ config('tecnocel.name') }}</title>
    <style nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        *, *::before, *::after { box-sizing: border-box; }
        body { margin: 0; font: 16px/1.5 system-ui, sans-serif; color: #1a1a1a; background: #f6f6f4; }
        main { max-width: 52rem; margin: 0 auto; padding: 1rem; }
        h1 { font-size: 1.5rem; margin: 0.5rem 0 1rem; }
        nav ul { display: flex; flex-wrap: wrap; gap: 0.5rem 1rem; list-style: none; padding: 0; margin: 0; }
        .lista { list-style: none; padding: 0; margin: 0; }
        a, button { min-height: 44px; display: inline-flex; align-items: center; }
        a { color: #0b4f9c; }
        button, .botao { padding: 0 1rem; font: inherit; border: 1px solid #1a1a1a; border-radius: 6px; background: #fff; color: #1a1a1a; cursor: pointer; text-decoration: none; }
        .principal { background: #0b4f9c; border-color: #0b4f9c; color: #fff; }
        .perigo { border-color: #9c1c1c; color: #9c1c1c; }
        :focus-visible { outline: 3px solid #f2a900; outline-offset: 2px; }
        input[type=text], input[type=email] { width: 100%; min-height: 44px; padding: 0 0.75rem; font: inherit; border: 1px solid #555; border-radius: 6px; }
        label { display: block; font-weight: 600; margin-bottom: 0.25rem; }
        fieldset { border: 1px solid #aaa; border-radius: 6px; margin: 1rem 0; }
        fieldset label { display: flex; align-items: center; gap: 0.5rem; min-height: 44px; font-weight: 400; }
        input[type=checkbox] { width: 1.5rem; height: 1.5rem; }
        .cartao { background: #fff; border: 1px solid #ccc; border-radius: 8px; padding: 1rem; margin: 0 0 0.75rem; overflow-wrap: anywhere; }
        .cartao h2 { font-size: 1.1rem; margin: 0; }
        .acoes { display: flex; flex-wrap: wrap; gap: 0.5rem; margin-top: 0.5rem; }
        .aviso { border: 2px solid #0b4f9c; background: #eef5ff; border-radius: 8px; padding: 0.75rem 1rem; margin: 0 0 1rem; }
        .erro { color: #9c1c1c; margin: 0.25rem 0; }
        code { font-size: 1.15rem; word-break: break-all; }
    </style>
</head>
<body>
    <main>
        <nav aria-label="Principal">
            <ul>
                <li><a href="{{ route('painel') }}">Painel</a></li>
                <li><a href="{{ route('usuarios.index') }}">Usuários</a></li>
                <li><a href="{{ route('conta.seguranca') }}">Segurança da conta</a></li>
                <li>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit">Sair</button>
                    </form>
                </li>
            </ul>
        </nav>
        {{ $slot }}
    </main>
</body>
</html>

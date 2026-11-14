<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('titulo') · {{ config('tecnocel.name') }}</title>
</head>
<body>
    <main>
        <h1>@yield('titulo')</h1>
        @if (session('status') && ! in_array(session('status'), ['two-factor-authentication-enabled', 'two-factor-authentication-confirmed', 'two-factor-authentication-disabled', 'recovery-codes-generated'], true))
            <p role="status">{{ session('status') }}</p>
        @endif
        @yield('conteudo')
    </main>
</body>
</html>

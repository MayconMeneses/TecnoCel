<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    {{-- D-99: sem JavaScript e sem dado da OS no titulo, que aparece na previa do link nas conversas. --}}
    <title>@yield('titulo')</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="16x16 32x32 48x48">
    @vite(['resources/css/app.css'])
</head>
<body class="acompanhar">
    <main>
        @yield('conteudo')
    </main>
</body>
</html>

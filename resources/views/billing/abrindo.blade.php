<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta http-equiv="refresh" content="0;url={{ $link }}">
    <title>Abrindo o Mercado Pago · {{ config('tecnocel.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css'])
</head>
<body>
    <main id="conteudo">
        <h1>Abrindo o Mercado Pago</h1>
        <p>Se a página não abrir sozinha, use o botão.</p>
        <p><a class="botao" href="{{ $link }}" data-abrir-pagamento>Ir para o Mercado Pago</a></p>
        <p><a href="{{ route('mensalidade') }}">Voltar para a mensalidade</a></p>
    </main>
</body>
</html>

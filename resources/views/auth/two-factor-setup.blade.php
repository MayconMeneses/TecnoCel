@extends('layouts.app')
@section('titulo', 'Segurança da conta')
@section('icone', 'seguranca')
@section('conteudo')
    @if ($obrigatorio)
        <p role="alert">Seu acesso exige verificação em duas etapas. Ative abaixo para continuar usando o sistema.</p>
    @endif
    @if ($codigos !== [])
        <h2>Códigos de recuperação</h2>
        <p>Guarde estes códigos em lugar seguro. Cada um vale uma vez e não será mostrado de novo.</p>
        <ul>
            @foreach ($codigos as $codigo)
                <li><code>{{ $codigo }}</code></li>
            @endforeach
        </ul>
    @endif

    @if ($ativo)
        <p>Verificação em duas etapas ativa.</p>
        <form method="POST" action="{{ url('/user/two-factor-recovery-codes') }}">
            @csrf
            <button type="submit">Gerar novos códigos de recuperação</button>
        </form>
        <form method="POST" action="{{ url('/user/two-factor-authentication') }}">
            @csrf
            @method('DELETE')
            <button class="perigo" type="submit"><x-icone nome="bloquear" />Desativar verificação em duas etapas</button>
        </form>
    @elseif ($pendente)
        <p>Leia o QR code no aplicativo autenticador ou digite a chave <code>{{ $chave }}</code> e informe o código gerado.</p>
        <img src="{{ $qr }}" alt="QR code para o aplicativo autenticador" width="200" height="200">
        <form method="POST" action="{{ url('/user/confirmed-two-factor-authentication') }}">
            @csrf
            <p>
                <label for="code">Código do aplicativo</label>
                <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" required>
            </p>
            @if ($errors->hasBag('confirmTwoFactorAuthentication'))
                <p role="alert">Código inválido. Confira o aplicativo e tente de novo.</p>
            @endif
            <button type="submit"><x-icone nome="check" />Ativar</button>
        </form>
    @else
        <p>A verificação em duas etapas está desativada.</p>
        <form method="POST" action="{{ url('/user/two-factor-authentication') }}">
            @csrf
            <button type="submit"><x-icone nome="check" />Ativar verificação em duas etapas</button>
        </form>
    @endif
    <p><a href="{{ route('painel') }}">Voltar ao painel</a></p>
@endsection

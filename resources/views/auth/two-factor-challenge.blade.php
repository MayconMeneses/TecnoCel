@extends('layouts.app')
@section('titulo', 'Confirmar acesso')
@section('entrada', 'sim')
@section('conteudo')
    <form method="POST" action="{{ route('two-factor.login') }}">
        @csrf
        <p>
            <label for="code">Código do aplicativo autenticador</label>
            <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" autofocus>
        </p>
        <p>
            <label for="recovery_code">Ou um código de recuperação</label>
            <input id="recovery_code" name="recovery_code" type="text" autocomplete="off">
        </p>
        @if ($errors->any())
            <p role="alert">Código inválido. Confira e tente de novo.</p>
        @endif
        <p><button type="submit"><x-icone nome="check" />Confirmar</button></p>
    </form>
@endsection

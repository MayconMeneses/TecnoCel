@extends('auth.layout')
@section('titulo', 'Trocar senha')
@section('conteudo')
    <form method="POST" action="{{ route('senha.trocar') }}">
        @csrf
        <p>
            <label for="current_password">Senha atual</label><br>
            <input id="current_password" name="current_password" type="password" autocomplete="current-password" required autofocus>
        </p>
        <p>
            <label for="password">Nova senha (mínimo de 12 caracteres)</label><br>
            <input id="password" name="password" type="password" autocomplete="new-password" required minlength="12">
        </p>
        <p>
            <label for="password_confirmation">Repita a nova senha</label><br>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required minlength="12">
        </p>
        @foreach ($errors->all() as $erro)
            <p role="alert">{{ $erro }}</p>
        @endforeach
        <p><button type="submit">Salvar nova senha</button></p>
    </form>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit">Sair</button>
    </form>
@endsection

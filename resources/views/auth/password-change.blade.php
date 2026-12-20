@extends('layouts.app')
@section('titulo', 'Trocar senha')
@section('entrada', 'sim')
@section('conteudo')
    <form method="POST" action="{{ route('senha.trocar') }}">
        @csrf
        <p>
            <label for="current_password">Senha atual</label>
            <input id="current_password" name="current_password" type="password" autocomplete="current-password" required autofocus>
        </p>
        <p>
            <label for="password">Nova senha (mínimo de 12 caracteres)</label>
            <input id="password" name="password" type="password" autocomplete="new-password" required minlength="12">
        </p>
        <p>
            <label for="password_confirmation">Repita a nova senha</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required minlength="12">
        </p>
        @foreach ($errors->all() as $erro)
            <p role="alert">{{ $erro }}</p>
        @endforeach
        <p><button type="submit"><x-icone nome="salvar" />Salvar nova senha</button></p>
    </form>
    {{-- Sem a barra nesta tela (D-90): o botao de sair fica aqui. --}}
    <form method="POST" action="{{ route('logout') }}" class="entrada-sair">
        @csrf
        <button type="submit" class="fantasma"><x-icone nome="sair" />Sair</button>
    </form>
@endsection

@extends('layouts.app')
@section('titulo', 'Entrar')
@section('entrada', 'sim')
@section('conteudo')
    <form method="POST" action="{{ route('login') }}">
        @csrf
        <p>
            <label for="email">E-mail</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
        </p>
        <p>
            <label for="password">Senha</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
        </p>
        @error('email')
            <p role="alert">{{ $message }}</p>
        @enderror
        <p><button type="submit"><x-icone nome="entrar" />Entrar</button></p>
    </form>
@endsection

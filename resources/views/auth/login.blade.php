@extends('auth.layout')
@section('titulo', 'Entrar')
@section('conteudo')
    <form method="POST" action="{{ route('login') }}">
        @csrf
        <p>
            <label for="email">E-mail</label><br>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
        </p>
        <p>
            <label for="password">Senha</label><br>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
        </p>
        @error('email')
            <p role="alert">{{ $message }}</p>
        @enderror
        <p><button type="submit">Entrar</button></p>
    </form>
@endsection

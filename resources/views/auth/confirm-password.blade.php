@extends('layouts.app')
@section('titulo', 'Confirmar senha')
@section('conteudo')
    <p>Esta ação pede que você confirme a senha.</p>
    <form method="POST" action="{{ route('password.confirm') }}">
        @csrf
        <p>
            <label for="password">Senha</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required autofocus>
        </p>
        @error('password')
            <p role="alert">{{ $message }}</p>
        @enderror
        <p><button type="submit"><x-icone nome="check" />Confirmar senha</button></p>
    </form>
@endsection

@extends('layouts.app')
@section('titulo', 'Criar sua senha')
@section('entrada', 'sim')
@section('conteudo')
    {{-- D-109: o codigo vem no fragmento do link (#token=...); ativar.js o passa para o campo escondido. --}}
    <form method="POST" action="{{ route('login.activate') }}" data-ativar>
        @csrf
        <p>É a senha do administrador da sua loja. Depois, entre com o seu e-mail.</p>
        <input type="hidden" name="token" value="{{ old('token') }}">
        <p>
            <label for="password">Senha (mínimo de 12 caracteres)</label>
            <input id="password" name="password" type="password" autocomplete="new-password" required minlength="12" maxlength="1024">
        </p>
        <p>
            <label for="password_confirmation">Repita a senha</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required minlength="12" maxlength="1024">
        </p>
        <p role="alert" data-ativar-erro @if (! $errors->any()) hidden @endif>{{ $errors->first() }}</p>
        <p><button type="submit"><x-icone nome="salvar" />Criar senha</button></p>
    </form>
@endsection

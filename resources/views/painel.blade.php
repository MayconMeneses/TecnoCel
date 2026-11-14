@extends('auth.layout')
@section('titulo', 'Painel')
@section('conteudo')
    <p>Você está conectado.</p>
    <p><a href="{{ route('conta.seguranca') }}">Segurança da conta</a></p>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit">Sair</button>
    </form>
@endsection

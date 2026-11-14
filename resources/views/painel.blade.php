@extends('auth.layout')
@section('titulo', 'Painel')
@section('conteudo')
    <p>Você está conectado.</p>
    @can('users.view')
        <p><a href="{{ route('usuarios.index') }}">Usuários da loja</a></p>
    @endcan
    <p><a href="{{ route('conta.seguranca') }}">Segurança da conta</a></p>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit">Sair</button>
    </form>
@endsection

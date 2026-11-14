@extends('layouts.app')
@section('titulo', 'Painel')
@section('conteudo')
    <p>Você está conectado.</p>
    @can('users.view')
        <p><a href="{{ route('usuarios.index') }}">Usuários da loja</a></p>
    @endcan
    <p><a href="{{ route('conta.seguranca') }}">Segurança da conta</a></p>
@endsection
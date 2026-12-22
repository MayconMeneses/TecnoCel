@extends('layouts.app')
@section('titulo', 'Página não encontrada')
@section('entrada', 'sim')
@section('conteudo')
    <p>O endereço pode ter mudado ou não existe mais.</p>
    <p><a class="botao principal" href="{{ url('/') }}"><x-icone nome="seta-esq" />Voltar ao início</a></p>
@endsection

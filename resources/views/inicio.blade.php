@extends('layouts.app')
@section('titulo', config('tecnocel.name'))
@section('conteudo')
    <p>Ambiente em preparação.</p>
    <p><a class="botao principal" href="{{ route('login') }}">Entrar</a></p>
@endsection
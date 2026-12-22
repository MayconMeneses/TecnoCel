@extends('layouts.app')
@section('titulo', 'Escolher a loja')
@section('entrada', 'sim')
@section('conteudo')
    <p>Este e-mail entra em mais de uma loja. Em qual você quer entrar agora?</p>
    @foreach ($lojas as $id => $nome)
        <form method="POST" action="{{ route('login.store-choice') }}">
            @csrf
            <input type="hidden" name="store" value="{{ $id }}">
            <p><button type="submit"><x-icone nome="entrar" />{{ $nome }}</button></p>
        </form>
    @endforeach
    <p><a href="{{ route('login') }}">Voltar</a></p>
@endsection

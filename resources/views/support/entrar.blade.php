@extends('layouts.app')
@section('titulo', 'Modo Suporte')
@section('conteudo')
    {{-- D-81: o link do painel traz o token no fragmento (#token=...&cliente=...), que nunca vai a servidor nem a log.
         suporte-entrar.js le, apaga da barra de endereco e envia por POST. --}}
    <form method="POST" action="{{ route('suporte.entrar') }}" data-suporte-entrar>
        @csrf
        <input type="hidden" name="token" value="">
        <input type="hidden" name="cliente" value="">
        @isset($erro)
            <p role="alert">{{ $erro }}</p>
        @else
            <p role="status" data-suporte-entrar-status>Confirmando o acesso de suporte…</p>
        @endisset
        @error('token')
            <p role="alert">Link de suporte inválido. Gere outro link no painel.</p>
        @enderror
    </form>
@endsection

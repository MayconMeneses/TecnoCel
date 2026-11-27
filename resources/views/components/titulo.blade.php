@props(['icone', 'sub' => null])
{{-- Cabecalho da tela (D-65): o icone da secao num quadro azul, como no painel e no menu, ao lado do titulo. --}}
<div class="cabecalho-tela">
    <span class="cabecalho-icone"><x-icone :nome="$icone" /></span>
    <div>
        <h1>{{ $slot }}</h1>
        @if ($sub)
            <p class="cabecalho-sub">{{ $sub }}</p>
        @endif
    </div>
</div>

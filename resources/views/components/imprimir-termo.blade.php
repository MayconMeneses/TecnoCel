@props(['url', 'numero' => null, 'nome' => 'Termo de garantia', 'arquivo' => 'termo-de-garantia.pdf'])
{{-- D-93: o documento (termo de garantia ou, na D-101, comprovante de entrada) sai direto na impressora (imprimir.js). Sem
     script, o link abre o PDF. --}}
<p class="imprimir-termo">
    <span>{{ $nome }}{{ $numero === null ? '' : ' '.$numero }}</span>
    <a {{ $attributes->merge(['class' => 'botao suave']) }} href="{{ $url }}" target="_blank" rel="noopener" data-imprimir data-nome="{{ $nome }}" data-arquivo="{{ $arquivo }}" title="Imprimir" aria-label="Imprimir {{ mb_strtolower($nome) }}{{ $numero === null ? '' : ' '.$numero }}"><x-icone nome="imprimir" /></a>
</p>

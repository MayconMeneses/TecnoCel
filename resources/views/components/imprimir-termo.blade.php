@props(['url', 'numero' => null])
{{-- D-93: o termo de garantia sai direto na impressora (imprimir.js). Sem script, o link abre o PDF. --}}
<p class="imprimir-termo">
    <span>Termo de garantia{{ $numero === null ? '' : ' '.$numero }}</span>
    <a {{ $attributes->merge(['class' => 'botao suave']) }} href="{{ $url }}" target="_blank" rel="noopener" data-imprimir title="Imprimir" aria-label="Imprimir termo de garantia{{ $numero === null ? '' : ' '.$numero }}"><x-icone nome="imprimir" /></a>
</p>

@props(['nome'])
{{-- Icones do menu: um conjunto so, traco de 1.8 em grade de 24 px, decorativos (o texto ao lado da o nome). --}}
@php
    $caminhos = [
        'painel' => 'M4 4h7v7H4zM13 4h7v4h-7zM13 10h7v10h-7zM4 13h7v7H4z',
        'usuarios' => 'M9 11a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7ZM2.5 20a6.5 6.5 0 0 1 13 0M16 4.3a3.5 3.5 0 0 1 0 6.4M18.5 14.2A6.5 6.5 0 0 1 21.5 20',
        'clientes' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM4.5 20.5a7.5 7.5 0 0 1 15 0',
        'ordens' => 'M8 2.5h8a1.5 1.5 0 0 1 1.5 1.5v16a1.5 1.5 0 0 1-1.5 1.5H8A1.5 1.5 0 0 1 6.5 20V4A1.5 1.5 0 0 1 8 2.5ZM10.5 18.5h3M10 7l1.5 1.5L14 6',
        'vendas' => 'M3.5 4.5h2l2.2 10.2a1.5 1.5 0 0 0 1.5 1.2h7.6a1.5 1.5 0 0 0 1.5-1.1L20 8H6.4M10 20.5h.01M17 20.5h.01',
        'despesas' => 'M6 2.5h12v19l-3-2-3 2-3-2-3 2zM9 8h6M9 12h6M9 16h3',
        'relatorios' => 'M4 20.5h16M7 17V11M12 17V6M17 17v-4',
        'auditoria' => 'M12 2.5 4.5 5.5v6c0 4.6 3.2 8.4 7.5 10 4.3-1.6 7.5-5.4 7.5-10v-6zM9 12l2 2 4-4',
        'loja' => 'M4 9.5V20h16V9.5M3 9.5 5 4h14l2 5.5a3 3 0 0 1-6 0 3 3 0 0 1-6 0 3 3 0 0 1-6 0ZM10 20v-5h4v5',
        'seguranca' => 'M6.5 10.5h11a1.5 1.5 0 0 1 1.5 1.5v7a1.5 1.5 0 0 1-1.5 1.5h-11A1.5 1.5 0 0 1 5 19v-7a1.5 1.5 0 0 1 1.5-1.5ZM8.5 10.5V7.5a3.5 3.5 0 0 1 7 0v3M12 14.5v2',
        'estoque' => 'M3.5 7.5 12 3l8.5 4.5v9L12 21l-8.5-4.5zM3.5 7.5 12 12l8.5-4.5M12 12v9',
        'cliente-novo' => 'M10 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM2.5 20.5a7.5 7.5 0 0 1 12-6M18.5 14v7M15 17.5h7',
        'sair' => 'M14 4.5h4.5A1.5 1.5 0 0 1 20 6v12a1.5 1.5 0 0 1-1.5 1.5H14M10 16.5 5.5 12 10 7.5M5.5 12h10',
    ];
@endphp
<svg {{ $attributes->merge(['class' => 'icone']) }} viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="{{ $caminhos[$nome] }}" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
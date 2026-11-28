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
        'mais' => 'M12 5v14M5 12h14',
        'salvar' => 'M5 3.5h11l3.5 3.5v12a1.5 1.5 0 0 1-1.5 1.5H5A1.5 1.5 0 0 1 3.5 19V5A1.5 1.5 0 0 1 5 3.5ZM8 3.5v5h7v-5M7.5 20.5v-6h9v6',
        'check' => 'M4.5 12.5 9.5 17.5 19.5 6.5',
        'lixeira' => 'M4 6.5h16M9.5 6.5V4h5v2.5M6.5 6.5l1 13.5h9l1-13.5M10 10.5v6M14 10.5v6',
        'bloquear' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18ZM5.6 5.6l12.8 12.8',
        'camera' => 'M4.5 7.5h3l1.5-2.5h6l1.5 2.5h3A1.5 1.5 0 0 1 21 9v9.5a1.5 1.5 0 0 1-1.5 1.5h-15A1.5 1.5 0 0 1 3 18.5V9a1.5 1.5 0 0 1 1.5-1.5ZM12 17a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7Z',
        'baixar' => 'M12 3.5v12M7 11l5 5 5-5M4.5 20.5h15',
        'seta-esq' => 'M19 12H5M11 6l-6 6 6 6',
        'seta-dir' => 'M5 12h14M13 6l6 6-6 6',
        'lapis' => 'M4 20h4L19 9a2.8 2.8 0 0 0-4-4L4 16zM13.5 6.5l4 4',
        'enviar' => 'M21 3 3 10.5l7 3 3 7zM10 13.5 21 3',
        'entrar' => 'M10 4.5H5.5A1.5 1.5 0 0 0 4 6v12a1.5 1.5 0 0 0 1.5 1.5H10M14 16.5l4.5-4.5L14 7.5M18.5 12h-10',
        'lista' => 'M8.5 6h12M8.5 12h12M8.5 18h12M4 6h.01M4 12h.01M4 18h.01',
        'play' => 'M7 4.5v15l12-7.5z',
        'garantia' => 'M12 15a5.5 5.5 0 1 0 0-11 5.5 5.5 0 0 0 0 11ZM9.5 9.5l1.75 1.75L14.5 8M8.5 14l-1.5 7 5-2.5 5 2.5-1.5-7',
        'sair' => 'M14 4.5h4.5A1.5 1.5 0 0 1 20 6v12a1.5 1.5 0 0 1-1.5 1.5H14M10 16.5 5.5 12 10 7.5M5.5 12h10',
    ];
@endphp
<svg {{ $attributes->merge(['class' => 'icone']) }} viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="{{ $caminhos[$nome] }}" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
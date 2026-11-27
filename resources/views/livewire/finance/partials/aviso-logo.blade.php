{{-- O termo usa o logotipo da propria loja (D-57); sem ele, a logo do sistema (D-62). Avisa onde enviar o da loja. --}}
@unless ($storeHasLogo)
    <p class="dica" data-sem-logo>O termo sai com a logo do sistema.
        @can('store.settings.manage')
            Para usar a logo da loja, envie em <a href="{{ route('loja.dados') }}">Dados da loja</a>.
        @else
            Para usar a logo da loja, peça ao administrador para enviar em Dados da loja.
        @endcan
    </p>
@endunless

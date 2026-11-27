{{-- O termo usa o logotipo da propria loja (D-57), que e diferente da marca do sistema na barra. Sem ele, o termo sai sem
     logotipo e sem marca d'agua: avisa onde enviar. --}}
@unless ($storeHasLogo)
    <p class="dica" data-sem-logo>O termo sai sem o logotipo da loja.
        @can('store.settings.manage')
            Envie o logotipo em <a href="{{ route('loja.dados') }}">Dados da loja</a>.
        @else
            Peça ao administrador para enviar o logotipo em Dados da loja.
        @endcan
    </p>
@endunless

{{-- D-50: Vendas e Estoque lado a lado. --}}
<nav class="abas-paginas" aria-label="Vendas e estoque">
    <a href="{{ route('vendas.index') }}" @if (request()->routeIs('vendas.*')) aria-current="page" @endif>Vendas</a>
    @can('stock.view')
        <a href="{{ route('estoque.index') }}" @if (request()->routeIs('estoque.*')) aria-current="page" @endif>Estoque</a>
    @endcan
</nav>

<div>
    <x-titulo icone="clientes">Clientes</x-titulo>
    @if (session('clientes'))
        <p class="aviso sucesso" role="status">{{ session('clientes') }}</p>
    @endif
    @if ($canManage)
        <p><a class="botao principal" href="{{ route('clientes.novo') }}"><x-icone nome="mais" />Cadastrar cliente</a></p>
    @endif
    <p>
        <label for="busca">Pesquisar por nome ou telefone</label>
        <input id="busca" type="search" wire:model.live.debounce.300ms="search" autocomplete="off" maxlength="120">
    </p>
    @if ($customers->isEmpty())
        <p class="aviso" role="status">{{ $search === '' ? 'Nenhum cliente cadastrado ainda.' : 'Nenhum cliente encontrado para essa pesquisa.' }}</p>
    @endif
    <ul class="lista">
        @foreach ($customers as $c)
            <li class="cartao" wire:key="customer-{{ $c->id }}">
                <h2><a href="{{ route('clientes.show', ['customer' => $c->public_id]) }}">{{ $c->name }}</a></h2>
                <p>Telefone: {{ $c->phone }}</p>
            </li>
        @endforeach
    </ul>
    @if ($customers->currentPage() > 1 || $customers->hasMorePages())
        <nav class="acoes" aria-label="Páginas">
            @if ($customers->currentPage() > 1)
                <button type="button" wire:click="previousPage"><x-icone nome="seta-esq" />Página anterior</button>
            @endif
            @if ($customers->hasMorePages())
                <button type="button" wire:click="nextPage"><x-icone nome="seta-dir" />Próxima página</button>
            @endif
        </nav>
    @endif
</div>

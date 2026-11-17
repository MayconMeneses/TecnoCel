<div>
    <h1>Abrir ordem de serviço</h1>
    <p>Escolha o cliente que está entregando o aparelho.</p>
    <p>
        <label for="busca">Pesquisar cliente por nome ou telefone</label>
        <input id="busca" type="search" wire:model.live.debounce.300ms="search" autocomplete="off" maxlength="120">
    </p>
    @if ($customers->isEmpty())
        <p class="aviso" role="status">{{ $search === '' ? 'Nenhum cliente cadastrado ainda.' : 'Nenhum cliente encontrado para essa pesquisa.' }}</p>
    @endif
    <ul class="lista">
        @foreach ($customers as $c)
            <li class="cartao" wire:key="customer-{{ $c->id }}">
                <h2>{{ $c->name }}</h2>
                <p>Telefone: {{ $c->phone }}</p>
                <p><a class="botao principal" href="{{ route('ordens.abrir', ['customer' => $c->public_id]) }}">Abrir ordem para {{ $c->name }}</a></p>
            </li>
        @endforeach
    </ul>
    @if ($customers->currentPage() > 1 || $customers->hasMorePages())
        <nav class="acoes" aria-label="Páginas">
            @if ($customers->currentPage() > 1)
                <button type="button" wire:click="previousPage">Página anterior</button>
            @endif
            @if ($customers->hasMorePages())
                <button type="button" wire:click="nextPage">Próxima página</button>
            @endif
        </nav>
    @endif
    <p><a class="botao" href="{{ route('clientes.novo') }}">Cadastrar novo cliente</a></p>
</div>

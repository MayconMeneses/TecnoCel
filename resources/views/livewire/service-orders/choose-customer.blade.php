<div>
    <x-titulo icone="ordens">Abrir ordem de serviço</x-titulo>
    <p>Escolha o cliente que está entregando o aparelho.</p>
    <p>
        <label for="busca">Pesquisar cliente por nome ou telefone</label>
        <input id="busca" type="search" wire:model.live.debounce.300ms="search" autocomplete="off" maxlength="120">
    </p>
    @if ($customers->isEmpty())
        <p class="aviso" role="status">{{ $search === '' ? 'Nenhum cliente cadastrado ainda.' : 'Nenhum cliente encontrado para essa pesquisa.' }}</p>
    @endif
    @if ($customers->isNotEmpty())
        <ul class="lista-sugestoes" aria-label="Clientes">
            @foreach ($customers as $c)
                <li wire:key="customer-{{ $c->id }}">
                    <a href="{{ route('ordens.abrir', ['customer' => $c->public_id]) }}" aria-label="Abrir ordem para {{ $c->name }}, {{ $c->phone }}">{{ $c->name }} · {{ $c->phone }}</a>
                </li>
            @endforeach
        </ul>
    @endif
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
    <p><a class="botao" href="{{ route('clientes.novo') }}"><x-icone nome="mais" />Cadastrar novo cliente</a></p>
</div>

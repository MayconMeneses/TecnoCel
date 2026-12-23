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
    @if ($canCreate && ! $adding)
        <p><button type="button" wire:click="startCustomer"><x-icone nome="mais" />Cliente novo</button></p>
    @elseif ($canCreate)
        {{-- D-105: so o necessario para abrir a ordem; endereco, WhatsApp e observacoes ficam no cadastro do cliente. --}}
        <form wire:submit="createCustomer" class="cartao" data-cliente-novo>
            <h2>Cliente novo</h2>
            <p>
                <label for="novo-nome">Nome</label>
                <input id="novo-nome" type="text" wire:model="name" autocomplete="off" required maxlength="120">
                @error('name') <span class="erro" role="alert">{{ $message }}</span> @enderror
            </p>
            <p>
                <label for="novo-telefone">Telefone com DDD</label>
                <input id="novo-telefone" type="tel" wire:model.live.debounce.500ms="phone" autocomplete="off" required maxlength="20">
                @error('phone') <span class="erro" role="alert">{{ $message }}</span> @enderror
            </p>
            @if ($duplicates->isNotEmpty())
                <div class="aviso" role="status">
                    <p>Já existe cadastro com este telefone. Toque para abrir a ordem para esse cliente, ou continue mesmo assim.</p>
                    <ul>
                        @foreach ($duplicates as $d)
                            <li wire:key="dup-{{ $d->id }}"><a href="{{ route('ordens.abrir', ['customer' => $d->public_id]) }}">{{ $d->name }}</a></li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <button type="submit" class="principal" wire:loading.attr="disabled" wire:target="createCustomer"><x-icone nome="seta-dir" />Continuar para o aparelho</button>
        </form>
    @endif
</div>

<div>
    <x-titulo icone="ordens">Ordens de serviço</x-titulo>
    <div class="acoes">
        @if ($canCreate)
            <a class="botao principal" href="{{ route('ordens.nova') }}"><x-icone nome="mais" />Abrir ordem de serviço</a>
        @endif
        @if ($board !== null)
            <a class="botao" href="{{ route('ordens.index', ['view' => 'lista']) }}"><x-icone nome="lista" />Ver em lista</a>
        @else
            <a class="botao" href="{{ route('ordens.index') }}"><x-icone nome="painel" />Ver em quadro</a>
        @endif
        @if ($labels)
            <button type="button" class="botao-camera" data-camera-para data-camera-tipo="etiqueta"><x-icone nome="camera" />Ler etiqueta</button>
        @endif
    </div>

    {{-- D-77: preferencia guardada neste aparelho (aviso-entrega.js). --}}
    <div wire:ignore>
        <label class="som-entrega"><input type="checkbox" data-som-entrega checked>Avisar das entregas com som (neste aparelho)</label>
    </div>

    @if ($board !== null)
        @include('livewire.service-orders.partials.board')
    @else
        <p>
            <label for="busca">Pesquisar por protocolo, cliente ou IMEI</label>
            <input id="busca" type="search" wire:model.live.debounce.300ms="search" autocomplete="off" maxlength="120">
        </p>
        <p>
            <label for="filtro-status">Status</label>
            <select id="filtro-status" wire:model.live="status">
                <option value="">Todos os status</option>
                @foreach ($statuses as $s)
                    <option value="{{ $s->value }}">{{ $s->label() }}</option>
                @endforeach
            </select>
        </p>
        @if ($canAssign)
            <p>
                <label for="filtro-tecnico">Técnico</label>
                <select id="filtro-tecnico" wire:model.live="assignment">
                    <option value="">Todas as ordens</option>
                    <option value="none">Sem técnico (fila de atribuição)</option>
                </select>
            </p>
        @endif
        @if ($orders->isEmpty())
            <p class="aviso" role="status">{{ ($search === '' && $status === '' && $assignment === '') ? 'Nenhuma ordem de serviço ainda.' : 'Nenhuma ordem de serviço encontrada para essa pesquisa.' }}</p>
        @endif
        <ul class="lista">
            @foreach ($orders as $o)
                <li class="cartao" wire:key="order-{{ $o->id }}">
                    <h2><a href="{{ route('ordens.show', ['order' => $o->public_id]) }}">{{ $o->protocol() }}</a></h2>
                    <p>Cliente: {{ $o->customer->name }}</p>
                    <p>Aparelho: {{ $o->device_brand }} {{ $o->device_model }}</p>
                    <p>Status: {{ $o->status->label() }}</p>
                    <p>Técnico: {{ $o->technician?->name ?? 'sem técnico' }}</p>
                    <p>Entrada em {{ $o->received_at->timezone('America/Fortaleza')->format('d/m/Y H:i') }}</p>
                </li>
            @endforeach
        </ul>
        @if ($orders->currentPage() > 1 || $orders->hasMorePages())
            <nav class="acoes" aria-label="Páginas">
                @if ($orders->currentPage() > 1)
                    <button type="button" wire:click="previousPage"><x-icone nome="seta-esq" />Página anterior</button>
                @endif
                @if ($orders->hasMorePages())
                    <button type="button" wire:click="nextPage"><x-icone nome="seta-dir" />Próxima página</button>
                @endif
            </nav>
        @endif
    @endif
</div>

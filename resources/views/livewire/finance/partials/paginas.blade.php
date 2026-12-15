{{-- Paginas da lista do mes (trait PicksMonth). Recebe $rows (paginador). --}}
@if ($rows->lastPage() > 1)
    <p class="acoes">
        @if (! $rows->onFirstPage())
            <button type="button" wire:click="irPara({{ $rows->currentPage() - 1 }})">Anteriores</button>
        @endif
        <span class="dica">Página {{ $rows->currentPage() }} de {{ $rows->lastPage() }}</span>
        @if ($rows->hasMorePages())
            <button type="button" wire:click="irPara({{ $rows->currentPage() + 1 }})"><x-icone nome="seta-dir" />Próximos</button>
        @endif
    </p>
@endif

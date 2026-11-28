{{-- D-66: aba Garantias. OS entregues com garantia, pesquisa por protocolo, cliente ou aparelho, situacao e termo. --}}
<div>
    <x-titulo icone="garantia" sub="Consertos entregues com garantia. Pesquise pelo número da ordem (ex.: 123/26), pelo cliente ou pelo aparelho.">Garantias</x-titulo>
    <p>
        <label for="busca-garantia">Pesquisar garantia</label>
        <input id="busca-garantia" type="search" wire:model.live.debounce.300ms="search" autocomplete="off" maxlength="120" placeholder="Ex.: 123/26, Maria, Samsung A15">
    </p>
    @if ($rows === [])
        <p class="aviso" role="status">{{ $search === '' ? 'Nenhuma garantia ainda: ela começa quando a ordem consertada é entregue.' : 'Nenhuma garantia encontrada para essa pesquisa.' }}</p>
    @endif
    <ul class="lista" data-garantias>
        @foreach ($rows as $r)
            @php($o = $r['order'])
            <li class="cartao" wire:key="garantia-{{ $o->id }}" data-garantia="{{ $o->protocol() }}">
                <h2><a href="{{ route('ordens.show', ['order' => $o->public_id]) }}">Ordem {{ $o->protocol() }}</a></h2>
                <p>
                    @if ($r['situacao'] === 'vigente')
                        <span class="etiqueta" data-tom="pronto">Vigente</span>
                    @elseif ($r['situacao'] === 'vencida')
                        <span class="etiqueta" data-tom="espera">Vencida</span>
                    @else
                        <span class="etiqueta">Prazo a definir</span>
                    @endif
                </p>
                <p>Cliente: {{ $o->customer->name }}</p>
                <p>Aparelho: {{ $o->device_brand }} {{ $o->device_model }}</p>
                <p>Entregue em {{ $r['deliveredAt']?->format('d/m/Y') ?? 'não registrada' }} · Garantia até {{ $r['endsOn']?->format('d/m/Y') ?? 'a definir' }}</p>
                @if ($canDownloadTerm)
                    <p><a class="botao suave" href="{{ route('ordens.termo', ['order' => $o->public_id]) }}" target="_blank" rel="noopener"><x-icone nome="baixar" />Baixar termo de garantia (PDF)</a></p>
                @endif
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
</div>

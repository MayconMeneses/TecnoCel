{{-- D-117: venda rapida. Um toque no + poe o produto no carrinho; as abas saem do nome dos itens. --}}
<div class="prateleira" data-prateleira>
    <div class="prateleira-abas" role="group" aria-label="Grupos de produtos">
        @foreach ($shelf['tabs'] as $chave => $rotulo)
            <button type="button" wire:key="aba-{{ $chave }}" wire:click="showShelf('{{ $chave }}')" aria-pressed="{{ $shelf['tab'] === $chave ? 'true' : 'false' }}">{{ $rotulo }}</button>
        @endforeach
    </div>
    @error('shelf') <p class="erro" role="alert">{{ $message }}</p> @enderror
    @if ($shelf['items']->isEmpty())
        <p class="dica" role="status">{{ $shelf['tab'] === '' ? 'Nenhum produto com saldo tem esse nome ou código.' : 'Nenhum produto com saldo no estoque. Cadastre ou dê entrada na aba Estoque.' }}</p>
    @else
        <ul class="prateleira-lista" aria-label="Produtos para vender">
            @foreach ($shelf['items'] as $p)
                @php($q = $inCart[$p->public_id] ?? 0)
                <li wire:key="prateleira-{{ $p->public_id }}" @if ($q > 0) data-na-venda @endif>
                    @if ($foto = \App\Domain\Stock\StockPhoto::url($p))
                        <img src="{{ $foto }}" alt="" width="60" height="60" loading="lazy">
                    @else
                        <span class="prateleira-sem-foto" aria-hidden="true"><x-icone nome="estoque" /></span>
                    @endif
                    <span class="prateleira-nome"><strong>{{ $p->name }}</strong><small>{{ $p->balance() }} em estoque{{ $p->device_imei ? ' · IMEI '.$p->device_imei : '' }}</small></span>
                    <span class="prateleira-preco">{{ $p->sale_price?->format() ?? 'sem preço' }}</span>
                    <span class="prateleira-toques">
                        @if ($q > 0)
                            <button type="button" class="suave" wire:click="takeOne('{{ $p->public_id }}')" wire:loading.attr="disabled" wire:target="takeOne('{{ $p->public_id }}')" aria-label="Tirar um {{ $p->name }} da venda">−</button>
                            <output aria-label="Na venda">{{ $q }}</output>
                        @endif
                        <button type="button" class="{{ $q > 0 ? 'principal' : '' }}" wire:click="putOne('{{ $p->public_id }}')" wire:loading.attr="disabled" wire:target="putOne('{{ $p->public_id }}')" aria-label="Pôr {{ $p->name }} na venda">+</button>
                    </span>
                </li>
            @endforeach
        </ul>
        @if ($shelf['more'] > 0)
            <p class="dica">Mais {{ $shelf['more'] }} nesta lista. Escreva o nome no campo acima para achar.</p>
        @endif
    @endif
    @if ($lines !== [])
        <div class="barra-receber" data-barra-receber>
            <span>{{ array_sum(array_map(fn (array $l): int => max(0, (int) $l['quantity']), $lines)) }} na venda<strong>{{ $total->format() }}</strong></span>
            <a class="botao" href="#receber">Receber</a>
        </div>
    @endif
</div>

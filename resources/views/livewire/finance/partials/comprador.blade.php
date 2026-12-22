{{-- D-56: cliente comprador, do cadastro (sai no termo de garantia do aparelho). --}}
<div class="comprador" data-comprador>
    @if ($buyer !== '')
        <p class="lancamento-linha"><span><strong>Cliente:</strong> {{ $buyerName }}</span>
            <button type="button" wire:click="clearBuyer">Trocar cliente</button>
        </p>
    @else
        <p>
            <label for="{{ $buyerId }}">Cliente (pesquise pelo nome ou telefone)</label>
            <input id="{{ $buyerId }}" type="search" wire:model.live.debounce.400ms="buyerSearch" maxlength="80" autocomplete="off">
            @error('customer') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        @if ($buyerOptions->isNotEmpty())
            <ul class="lista-sugestoes" aria-label="Clientes encontrados">
                @foreach ($buyerOptions as $c)
                    <li wire:key="{{ $buyerId }}-{{ $c->public_id }}">
                        <button type="button" wire:click="pickBuyer('{{ $c->public_id }}')">{{ $c->name }} · {{ $c->phone }}</button>
                    </li>
                @endforeach
            </ul>
        @elseif (mb_strlen(trim($buyerSearch)) >= 2)
            <p class="dica">Nenhum cliente encontrado. <a href="{{ route('clientes.novo') }}" target="_blank" rel="noopener">Cadastrar cliente</a> e pesquise de novo.</p>
        @endif
    @endif
</div>

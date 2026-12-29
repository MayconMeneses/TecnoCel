<div>
    <x-titulo icone="estoque">{{ $item->name }}</x-titulo>
    @include('livewire.finance.partials.abas-vendas')
    @if ($feedback !== '')
        <p class="aviso sucesso" role="status">{{ $feedback }}</p>
    @endif
    @error('archive') <p class="erro" role="alert">{{ $message }}</p> @enderror

    <section class="cartao" aria-labelledby="titulo-item" data-item>
        <h2 id="titulo-item">Resumo</h2>
        <p>Tipo: {{ $item->kind->label() }}@if ($item->device_condition) ({{ $item->device_condition->label() }})@endif</p>
        <p>Em estoque: <strong class="estoque-saldo" data-saldo>{{ $balance }}</strong></p>
        @if ($item->isLow())
            <p class="estoque-baixo">Estoque baixo (mínimo {{ $item->min_quantity }})</p>
        @endif
        @if ($item->device_imei)
            <p>IMEI: {{ $item->device_imei }}</p>
        @endif
        @if ($item->device_color)
            <p>Cor: {{ $item->device_color }}</p>
        @endif
        <p>Custo: {{ $item->unit_cost?->format() ?? 'não informado' }} · Preço de venda: {{ $item->sale_price?->format() ?? 'não informado' }}</p>
        @if ($item->barcode)
            <p>Código de barras: {{ $item->barcode }}</p>
        @endif
        @if ($item->archived_at)
            <p class="aviso" role="status">Item arquivado. Uma entrada nova o reativa.</p>
        @endif
    </section>

    <livewire:stock.photo-form :item-id="$item->id" :wire:key="'foto-'.$item->id" />

    @if ($canEntry)
        <form wire:submit="entry" class="cartao" aria-labelledby="titulo-entrada">
            <h2 id="titulo-entrada">Dar entrada</h2>
            <div class="campos-linha">
                @if ($item->kind->value !== 'device')
                    <p>
                        <label for="entry-quantity">Quantidade que chegou</label>
                        <input id="entry-quantity" type="text" inputmode="numeric" wire:model="entryQuantity" autocomplete="off" maxlength="5">
                        @error('entryQuantity') <span class="erro" role="alert">{{ $message }}</span> @enderror
                    </p>
                @endif
                <p>
                    <label for="entry-cost">Custo, cada (R$, opcional)</label>
                    <input id="entry-cost" type="text" inputmode="decimal" wire:model="entryCost" autocomplete="off" maxlength="14" placeholder="0,00">
                    @error('entryCost') <span class="erro" role="alert">{{ $message }}</span> @enderror
                </p>
            </div>
            @if ($item->kind->value === 'device')
                @error('entryQuantity') <p class="erro" role="alert">{{ $message }}</p> @enderror
                <p class="dica">Aparelho é uma unidade: a entrada vale para quando ele volta para a loja.</p>
            @endif
            <p class="acoes"><button type="submit" class="principal" wire:loading.attr="disabled" wire:target="entry"><x-icone nome="check" />Registrar entrada</button></p>
        </form>
    @endif

    <details class="mais-detalhes" wire:ignore.self wire:key="extra-editar">
        <summary>{{ $item->kind->value === 'device' ? 'Ver e mudar preço e custo, ou apagar' : 'Ver e mudar nome, preço, custo, mínimo e código de barras, ou apagar' }}</summary>
        @include('livewire.stock.partials.editar')
    </details>

    @if ($canAdjust)
        <details class="mais-detalhes" wire:ignore.self wire:key="extra-ajuste">
            <summary>Ajustar saldo (perda, quebra, contagem)</summary>
            <form wire:submit="adjust">
                <div class="campos-linha">
                    <p>
                        <label for="adjust-delta">Quanto entra ou sai</label>
                        <input id="adjust-delta" type="text" wire:model="adjustDelta" autocomplete="off" maxlength="7" placeholder="Ex.: -2 ou 3">
                        @error('adjustDelta') <span class="erro" role="alert">{{ $message }}</span> @enderror
                    </p>
                    <p>
                        <label for="adjust-reason">Motivo</label>
                        <input id="adjust-reason" type="text" wire:model="adjustReason" autocomplete="off" maxlength="200">
                        @error('adjustReason') <span class="erro" role="alert">{{ $message }}</span> @enderror
                    </p>
                </div>
                <p class="dica">O ajuste pede a senha de novo e fica no histórico com o motivo.</p>
                <button type="submit" wire:confirm="Registrar o ajuste? O lançamento não pode ser editado depois."><x-icone nome="check" />Registrar ajuste</button>
            </form>
        </details>
    @endif

    <details class="mais-detalhes" wire:ignore.self wire:key="extra-historico" open>
        <summary>Histórico do item</summary>
        @include('livewire.stock.partials.historico')
    </details>

    <p class="acoes"><a class="botao" href="{{ route('estoque.index') }}">Voltar ao estoque</a></p>
</div>

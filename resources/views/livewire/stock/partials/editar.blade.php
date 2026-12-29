@if ($canRecord)
    <form wire:submit="update">
        @if ($item->kind->value !== 'device')
            <p>
                <label for="edit-name">Nome do item</label>
                <input id="edit-name" type="text" wire:model="editName" autocomplete="off" maxlength="200">
                @error('editName') <span class="erro" role="alert">{{ $message }}</span> @enderror
            </p>
        @endif
        <div class="campos-linha">
            <p>
                <label for="edit-cost">Custo, cada (R$)</label>
                <input id="edit-cost" type="text" inputmode="decimal" wire:model="editCost" autocomplete="off" maxlength="14">
                @error('editCost') <span class="erro" role="alert">{{ $message }}</span> @enderror
            </p>
            <p>
                <label for="edit-price">Preço de venda (R$)</label>
                <input id="edit-price" type="text" inputmode="decimal" wire:model="editPrice" autocomplete="off" maxlength="14">
                @error('editPrice') <span class="erro" role="alert">{{ $message }}</span> @enderror
            </p>
            @if ($item->kind->value !== 'device')
                <p>
                    <label for="edit-minimum">Estoque mínimo</label>
                    <input id="edit-minimum" type="text" inputmode="numeric" wire:model="editMinimum" autocomplete="off" maxlength="5">
                    @error('editMinimum') <span class="erro" role="alert">{{ $message }}</span> @enderror
                </p>
                <p>
                    <label for="edit-barcode">Código de barras</label>
                    {{-- O Enter do leitor so confirma o campo: nao envia o formulario. --}}
                    <input id="edit-barcode" type="text" wire:model="editBarcode" wire:keydown.enter.prevent autocomplete="off" maxlength="60">
                    <button type="button" class="botao-camera suave" data-camera-para="edit-barcode"><x-icone nome="camera" />Ler pela câmera</button>
                    @error('editBarcode') <span class="erro" role="alert">{{ $message }}</span> @enderror
                </p>
            @endif
        </div>
        <p class="acoes">
            <button type="submit"><x-icone nome="salvar" />Salvar dados do item</button>
            @if ($canEntry && $balance === 0 && ! $item->archived_at)
                <button class="perigo" type="button" wire:click="archive" wire:confirm="Arquivar o item? Ele sai da lista, mas o histórico fica."><x-icone nome="lixeira" />Arquivar item</button>
            @endif
        </p>
    </form>
    @if ($item->removed_at === null)
        @can('remove', $item)
            <details class="mais-detalhes" wire:ignore.self data-apagar-produto>
                <summary>Apagar produto</summary>
                <p class="dica">O produto some do estoque e da venda, e o código de barras fica livre. @if ($balance > 0) As {{ $balance }} unidades que restam saem do estoque. @endif As vendas já feitas continuam nos relatórios; se uma delas for anulada, o produto volta ao estoque. Se for só falta de estoque, não apague: dê entrada quando chegar mais.</p>
                <p class="acoes"><button class="perigo" type="button" wire:click="remove" wire:loading.attr="disabled" wire:target="remove" wire:confirm="Apagar {{ $item->name }} do estoque?"><x-icone nome="lixeira" />Apagar produto</button></p>
            </details>
        @endcan
    @endif
@else
    <p>Sem permissão para mudar este item.</p>
@endif

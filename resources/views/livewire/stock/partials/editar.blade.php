@if ($canRecord)
    <form wire:submit="update">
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
@else
    <p>Sem permissão para mudar este item.</p>
@endif

{{-- D-78: estornar um recebimento de fiado lancado errado. Recebe $recebimento (public_id). --}}
@if ($reversing === $recebimento)
    <form wire:submit="reverse" class="fiado-receber" data-fiado-estornar>
        <p>
            <label for="fiado-estorno-motivo">Motivo do estorno</label>
            <input id="fiado-estorno-motivo" type="text" maxlength="300" wire:model="reversalReason" autocomplete="off">
            @error('reversalReason') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        <p class="acoes">
            <button type="submit" class="perigo" wire:loading.attr="disabled" wire:target="reverse"><x-icone nome="bloquear" />Estornar recebimento</button>
            <button type="button" class="suave" wire:click="cancel">Cancelar</button>
        </p>
    </form>
@else
    <button type="button" class="perigo" wire:click="startReversal('{{ $recebimento }}')">Estornar</button>
@endif

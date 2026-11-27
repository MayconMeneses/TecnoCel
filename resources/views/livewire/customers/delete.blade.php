<details class="mais-detalhes" wire:ignore.self data-excluir-cliente>
    <summary>Excluir cliente</summary>
    <form wire:submit="delete">
        <p class="dica">Sem ordem de serviço, o cadastro é apagado. Com ordens de serviço, os dados pessoais são apagados e as OS e os pagamentos ficam guardados como "Cliente removido" (exigência legal). Não dá para desfazer. Pede a senha de novo.</p>
        <p>
            <label for="delete-reason">Motivo da exclusão</label>
            <input id="delete-reason" type="text" wire:model="deleteReason" maxlength="200" autocomplete="off" placeholder="Ex.: o cliente pediu a exclusão dos dados">
            @error('deleteReason') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        <button class="perigo" type="submit" wire:confirm="Excluir este cliente? Não dá para desfazer."><x-icone nome="lixeira" />Excluir cliente</button>
    </form>
</details>

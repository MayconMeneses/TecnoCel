<form wire:submit="assign">
    <p>
        <label for="technician">{{ $order->technician === null ? 'Atribuir técnico' : 'Trocar técnico' }}</label>
        <select id="technician" wire:model="technicianId">
            <option value="">Escolha um técnico</option>
            @foreach ($technicians as $t)
                <option value="{{ $t->id }}">{{ $t->name }}</option>
            @endforeach
        </select>
        @error('technicianId') <span class="erro" role="alert">{{ $message }}</span> @enderror
    </p>
    <button type="submit">{{ $order->technician === null ? 'Atribuir técnico' : 'Trocar técnico' }}</button>
</form>
@if ($technicians->isEmpty())
    <p class="aviso" role="status">Nenhum técnico ativo na loja. Cadastre um usuário com o papel Técnico.</p>
@endif

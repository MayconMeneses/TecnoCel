<div>
    <x-titulo icone="cliente-novo">{{ $editing ? 'Editar cliente' : 'Cadastrar cliente' }}</x-titulo>
    <form wire:submit="save">
        <p>
            <label for="name">Nome</label>
            <input id="name" type="text" wire:model="name" autocomplete="off" required maxlength="120">
            @error('name') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        <p>
            <label for="phone">Telefone com DDD</label>
            <input id="phone" type="tel" wire:model.live.debounce.500ms="phone" autocomplete="off" required maxlength="20">
            @error('phone') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        @if ($duplicates->isNotEmpty())
            <div class="aviso" role="status">
                <p>Possível cliente repetido: já existe cadastro com este telefone. Você pode salvar mesmo assim.</p>
                <ul>
                    @foreach ($duplicates as $d)
                        <li wire:key="dup-{{ $d->id }}"><a href="{{ route('clientes.show', ['customer' => $d->public_id]) }}">{{ $d->name }}</a></li>
                    @endforeach
                </ul>
            </div>
        @endif
        <p>
            <label for="whatsapp">WhatsApp com DDD (opcional)</label>
            <input id="whatsapp" type="tel" wire:model="whatsapp" autocomplete="off" maxlength="20">
            @error('whatsapp') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        <p>
            <label for="address">Endereço (opcional)</label>
            <input id="address" type="text" wire:model="address" autocomplete="off" maxlength="300" placeholder="Rua, número, bairro e ponto de referência">
            @error('address') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        <p>
            <label for="notes">Observações (opcional). Não registre senhas.</label>
            <textarea id="notes" wire:model="notes" rows="4" maxlength="1000"></textarea>
            @error('notes') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        <div class="acoes">
            <button type="submit" class="principal">{{ $editing ? 'Salvar alterações' : 'Cadastrar cliente' }}</button>
            <a class="botao" href="{{ route('clientes.index') }}">Voltar à lista</a>
        </div>
    </form>
</div>

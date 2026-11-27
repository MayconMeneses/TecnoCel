<div>
    <x-titulo icone="usuarios">{{ $editing ? 'Editar usuário' : 'Criar usuário' }}</x-titulo>
    @if ($message !== '')
        <p class="aviso" role="status">{{ $message }}</p>
    @endif
    @if ($revealed)
        <section class="aviso" role="status" aria-live="polite">
            <h2>Senha temporária de {{ $revealed->user->name }}</h2>
            <p><code data-senha-temporaria>{{ $revealed->temporaryPassword }}</code></p>
            <p>Anote agora e entregue ao usuário. Ela não será mostrada de novo e precisa ser trocada no primeiro acesso.</p>
        </section>
    @endif
    <form wire:submit="save">
        <p>
            <label for="name">Nome</label>
            <input id="name" type="text" wire:model="name" autocomplete="off" required maxlength="120" @disabled($editing)>
            @error('name') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        <p>
            <label for="email">E-mail</label>
            <input id="email" type="email" wire:model="email" autocomplete="off" required maxlength="254" @disabled($editing)>
            @error('email') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        <fieldset>
            <legend>Papéis</legend>
            @foreach ($allRoles as $papel)
                <label for="role-{{ $papel->value }}">
                    <input id="role-{{ $papel->value }}" type="checkbox" value="{{ $papel->value }}" wire:model="roles">
                    {{ $papel->label() }}
                </label>
            @endforeach
            @error('roles') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </fieldset>
        @error('user') <p class="erro" role="alert">{{ $message }}</p> @enderror
        <div class="acoes">
            <button type="submit" class="principal">{{ $editing ? 'Salvar papéis' : 'Criar usuário' }}</button>
            <a class="botao" href="{{ route('usuarios.index') }}">Voltar à lista</a>
        </div>
    </form>
    @if ($editing)
        <div class="acoes">
            <button type="button" wire:click="resetPassword" wire:confirm="Gerar uma nova senha temporária? As sessões do usuário serão encerradas.">Gerar nova senha temporária</button>
            <button type="button" class="perigo" wire:click="resetMfa" wire:confirm="Redefinir a verificação em duas etapas deste usuário?"><x-icone nome="bloquear" />Redefinir verificação em duas etapas</button>
        </div>
    @endif
</div>

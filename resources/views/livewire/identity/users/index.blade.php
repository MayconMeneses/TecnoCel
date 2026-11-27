<div>
    <x-titulo icone="usuarios">Usuários da loja</x-titulo>
    @if ($message !== '')
        <p class="aviso" role="status">{{ $message }}</p>
    @endif
    @if ($canManage)
        <p><a class="botao principal" href="{{ route('usuarios.novo') }}"><x-icone nome="mais" />Criar usuário</a></p>
    @endif
    <ul class="lista">
        @foreach ($users as $u)
            <li class="cartao" wire:key="user-{{ $u['id'] }}">
                <h2>{{ $u['name'] }}@if ($u['self']) (você)@endif</h2>
                <p>{{ $u['email'] }}</p>
                <p>
                    Papéis: {{ $u['roles'] === [] ? 'nenhum' : implode(', ', array_map(fn ($r) => $r->label(), $u['roles'])) }}.
                    Situação: {{ $u['active'] ? 'ativo' : 'desativado' }}.
                    Verificação em duas etapas: {{ $u['mfa'] ? 'ativa' : 'pendente' }}.
                </p>
                @if ($canManage && ! $u['self'])
                    <div class="acoes">
                        <a class="botao" href="{{ route('usuarios.editar', ['user' => $u['id']]) }}"><x-icone nome="lapis" />Editar</a>
                        @if ($u['active'])
                            <button type="button" class="perigo" wire:click="deactivate({{ $u['id'] }})" wire:confirm="Desativar {{ $u['name'] }}? O usuário perde o acesso agora."><x-icone nome="bloquear" />Desativar</button>
                        @endif
                    </div>
                @endif
            </li>
        @endforeach
    </ul>
</div>

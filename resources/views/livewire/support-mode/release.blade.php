{{-- D-85: o administrador ve o suporte conectado e libera ou desfaz cada area, sempre com a senha dele. --}}
<div>
    <x-titulo icone="seguranca" sub="O suporte do {{ $produto }} vê ordens, orçamentos e estoque. As outras áreas só abrem se você liberar, uma de cada vez.">Suporte conectado</x-titulo>
    @if ($feedback !== '')
        <p class="aviso sucesso" role="status">{{ $feedback }}</p>
    @endif
    @if ($sessao === null)
        <p class="aviso" role="status" data-sem-suporte>Nenhum suporte conectado agora. Quando o suporte entrar, aparece uma faixa no topo das telas.</p>
    @else
        <section class="cartao" aria-labelledby="titulo-quem" data-suporte-sessao>
            <h2 id="titulo-quem">Quem está conectado</h2>
            <p>{{ $sessao['email'] }}</p>
            <p class="dica">Entrou às {{ \Illuminate\Support\Carbon::parse($sessao['started_at'])->timezone('America/Fortaleza')->format('H:i') }}. O acesso termina sozinho às {{ \Illuminate\Support\Carbon::parse($sessao['expires_at'])->timezone('America/Fortaleza')->format('H:i') }}. Tudo o que o suporte fizer fica na Auditoria.</p>
        </section>
        <section class="cartao" aria-labelledby="titulo-areas">
            <h2 id="titulo-areas">Áreas</h2>
            <ul class="lista">
                @foreach ($nomes as $codigo => $nome)
                    <li class="cartao" wire:key="area-{{ $codigo }}" data-area="{{ $codigo }}">
                        <h3>{{ $nome }}
                            @if (in_array($codigo, $sessao['areas'], true))
                                <span class="etiqueta" data-tom="atencao">Liberada</span>
                            @else
                                <span class="etiqueta" data-tom="espera">Fechada</span>
                            @endif
                        </h3>
                        @if (in_array($codigo, $sessao['areas'], true))
                            <button type="button" wire:click="revoke('{{ $codigo }}')" data-desfazer="{{ $codigo }}"><x-icone nome="seguranca" />Desfazer liberação</button>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
        @if (count($sessao['areas']) < count($nomes))
            <form wire:submit="release" class="cartao" data-form-liberar>
                <h2>Liberar uma área</h2>
                <div class="campos-linha">
                    <p>
                        <label for="liberar-area">Área</label>
                        <select id="liberar-area" wire:model="area" required>
                            <option value="">Escolha</option>
                            @foreach ($nomes as $codigo => $nome)
                                @unless (in_array($codigo, $sessao['areas'], true))
                                    <option value="{{ $codigo }}">{{ $nome }}</option>
                                @endunless
                            @endforeach
                        </select>
                        @error('area') <span class="erro" role="alert">{{ $message }}</span> @enderror
                    </p>
                    <p>
                        <label for="liberar-senha">Sua senha</label>
                        <input id="liberar-senha" type="password" wire:model="password" autocomplete="current-password" required>
                        @error('senha') <span class="erro" role="alert">{{ $message }}</span> @enderror
                    </p>
                </div>
                <button type="submit" class="principal"><x-icone nome="seguranca" />Liberar para o suporte</button>
            </form>
        @endif
    @endif
</div>

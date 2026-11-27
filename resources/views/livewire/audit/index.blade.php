<div>
    <x-titulo icone="auditoria">Auditoria</x-titulo>
    <p class="dica">Quem fez o quê e quando. Os registros não podem ser alterados nem apagados por ninguém. Dados pessoais de clientes não aparecem: mostra só quais campos mudaram.</p>

    <nav class="abas-paginas" aria-label="O que ver">
        @foreach ($fontes as $chave => $nome)
            <a href="{{ route('auditoria.index', ['fonte' => $chave, 'de' => $de, 'ate' => $ate, 'usuario' => $usuario]) }}" @if ($fonte === $chave) aria-current="page" @endif>{{ $nome }}</a>
        @endforeach
    </nav>

    <div class="cartao estoque-filtros" role="group" aria-label="Filtros">
        <p>
            <label for="audit-de">De</label>
            <input id="audit-de" type="date" wire:model.live="de">
        </p>
        <p>
            <label for="audit-ate">Até</label>
            <input id="audit-ate" type="date" wire:model.live="ate">
        </p>
        <p>
            <label for="audit-usuario">Usuário</label>
            <select id="audit-usuario" wire:model.live="usuario">
                <option value="">Todos</option>
                @foreach ($users as $u)
                    <option value="{{ $u->id }}">{{ $u->name }}</option>
                @endforeach
            </select>
        </p>
    </div>

    <section class="cartao" aria-labelledby="titulo-registros">
        <header class="relatorio-cabeca">
            <h2 id="titulo-registros">{{ $fontes[$fonte] ?? $fontes['alteracoes'] }}</h2>
            <p class="dica">De {{ $periodo[0]->format('d/m/Y') }} a {{ $periodo[1]->format('d/m/Y') }} · {{ $rows->total() }} {{ $rows->total() === 1 ? 'registro' : 'registros' }}</p>
        </header>
        @if ($rows->isEmpty())
            <p class="aviso" role="status">Nenhum registro neste período.</p>
        @else
            <ul class="lancamentos" data-audit-rows>
                @foreach ($rows as $i => $r)
                    <li wire:key="audit-{{ $fonte }}-{{ $rows->currentPage() }}-{{ $i }}">
                        <div class="lancamento-linha">
                            <span>
                                @if ($r['link'])
                                    <a href="{{ $r['link'] }}">{{ $r['what'] }}</a>
                                @else
                                    {{ $r['what'] }}
                                @endif
                            </span>
                            <span class="dica">{{ $r['when']->timezone('America/Fortaleza')->format('d/m/Y H:i') }}</span>
                        </div>
                        <p class="dica">Por {{ $r['who'] }}@if ($r['detail'] !== '') · {{ $r['detail'] }}@endif</p>
                    </li>
                @endforeach
            </ul>
            @if ($rows->lastPage() > 1)
                <p class="acoes">
                    @if ($rows->currentPage() > 1)
                        <button type="button" wire:click="irPara({{ $rows->currentPage() - 1 }})">Anteriores</button>
                    @endif
                    <span class="dica">Página {{ $rows->currentPage() }} de {{ $rows->lastPage() }}</span>
                    @if ($rows->hasMorePages())
                        <button type="button" wire:click="irPara({{ $rows->currentPage() + 1 }})"><x-icone nome="seta-dir" />Próximos</button>
                    @endif
                </p>
            @endif
        @endif
    </section>
</div>

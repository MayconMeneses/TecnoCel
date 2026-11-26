<section class="cartao relatorio" aria-labelledby="rel-gar">
    <header class="relatorio-cabeca">
        <h3 id="rel-gar">Retornos em garantia</h3>
        <p class="dica">Abertos no período.</p>
    </header>
    <dl class="resumo">
        <div><dt>Total</dt><dd data-ind="returns_total">{{ $r->returns['total'] }}</dd></div>
        <div @if ($r->returns['covered'] > 0) data-tom="ok" @endif><dt>Cobertos</dt><dd data-ind="returns_covered">{{ $r->returns['covered'] }}</dd></div>
        <div><dt>Não cobertos</dt><dd data-ind="returns_not_covered">{{ $r->returns['not_covered'] }}</dd></div>
        <div @if ($r->returns['pending'] > 0) data-tom="atencao" @endif><dt>Aguardando decisão</dt><dd data-ind="returns_pending">{{ $r->returns['pending'] }}</dd></div>
    </dl>
</section>

<section class="cartao relatorio" aria-labelledby="rel-serv">
    <header class="relatorio-cabeca">
        <h3 id="rel-serv">Serviços realizados</h3>
        <p class="dica">Uma linha por OS concluída no período. Toque na linha para ver o que foi feito, a garantia e, se o aparelho voltar com problema, abrir o retorno.</p>
    </header>
    @if ($atendidas === [])
        <p class="aviso" role="status">Nenhum serviço concluído no período.</p>
    @else
        <ul class="lancamentos" data-servicos>
            @foreach ($atendidas as $a)
                <li wire:key="serv-{{ $a['public_id'] }}">
                    <a class="servico-linha" href="{{ route('ordens.show', ['order' => $a['public_id']]) }}">
                        <span class="lancamento-linha">
                            <strong>{{ $a['customer'] }}</strong>
                            <span class="dica">{{ \App\Domain\ServiceOrders\Models\ServiceOrder::formatProtocol($a['number'], $a['number_year']) }} · {{ \Carbon\CarbonImmutable::parse($a['concluded_at'])->timezone('America/Fortaleza')->format('d/m/Y') }}</span>
                        </span>
                        <span>{{ $a['device'] }}</span>
                        <span class="dica">{{ $a['items'] !== '' ? $a['items'] : 'sem itens no orçamento' }} · {{ \App\Domain\ServiceOrders\Enums\ServiceOrderStatus::from($a['stage'])->label() }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
        @if (count($atendidas) >= \App\Domain\Reports\ServicedOrders::LIMITE)
            <p class="dica">Mostrando as {{ \App\Domain\Reports\ServicedOrders::LIMITE }} mais recentes. Escolha um período menor para ver as outras.</p>
        @endif
        @if ($r->services !== [])
            <details class="mais-detalhes">
                <summary>Ver a soma por item</summary>
                <div class="tabela-rolagem">
                    <table class="tabela">
                        <thead><tr><th scope="col">Item</th><th scope="col">Tipo</th><th scope="col" class="num">Itens</th><th scope="col" class="num">Quantidade</th></tr></thead>
                        <tbody>
                            @foreach ($r->services as $s)
                                <tr wire:key="serv-soma-{{ md5($s['kind'].$s['service']) }}"><td>{{ $s['service'] }}</td><td>{{ $s['kind'] === 'part' ? 'Peça' : 'Serviço' }}</td><td class="num">{{ $s['items'] }}</td><td class="num">{{ $s['quantity'] }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </details>
        @endif
    @endif
</section>

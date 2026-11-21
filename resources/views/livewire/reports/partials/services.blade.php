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
        <p class="dica">Serviços e peças do orçamento aprovado das OS concluídas no período.</p>
    </header>
    @if ($r->services === [])
        <p class="aviso" role="status">Nenhum serviço concluído no período.</p>
    @else
        <div class="tabela-rolagem">
            <table class="tabela">
                <thead><tr><th scope="col">Item</th><th scope="col">Tipo</th><th scope="col" class="num">Itens</th><th scope="col" class="num">Quantidade</th></tr></thead>
                <tbody>
                    @foreach ($r->services as $s)
                        <tr wire:key="serv-{{ md5($s['kind'].$s['service']) }}"><td>{{ $s['service'] }}</td><td>{{ $s['kind'] === 'part' ? 'Peça' : 'Serviço' }}</td><td class="num">{{ $s['items'] }}</td><td class="num">{{ $s['quantity'] }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

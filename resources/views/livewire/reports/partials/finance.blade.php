<section class="cartao relatorio" aria-labelledby="rel-fin">
    <header class="relatorio-cabeca">
        <h3 id="rel-fin">Financeiro</h3>
        <p class="dica">Faturamento é o dinheiro que entrou, menos estornos.</p>
    </header>
    <dl class="resumo">
        <div><dt>Faturamento</dt><dd data-ind="revenue">{{ $r->result->revenue->format() }}</dd></div>
        <div><dt>Custos diretos</dt><dd data-ind="direct_cost">{{ $r->result->directCost->format() }}</dd></div>
        <div><dt>Custos de garantia</dt><dd data-ind="warranty_cost">{{ $r->result->warrantyCost->format() }}</dd></div>
        <div @if ($r->result->grossResult->isNegative()) data-tom="erro" @endif><dt>Resultado bruto</dt><dd data-ind="gross_result">{{ $r->result->grossResult->format() }}</dd></div>
    </dl>
    <div class="relatorio-colunas">
        <div>
            <h4>Recebimentos por forma de pagamento</h4>
            <dl class="linhas">
                <div><dt>Dinheiro</dt><dd data-ind="cash">{{ $r->receipts['cash']->format() }}</dd></div>
                <div><dt>Pix</dt><dd data-ind="pix">{{ $r->receipts['pix']->format() }}</dd></div>
                <div><dt>Cartão de débito</dt><dd data-ind="debit_card">{{ $r->receipts['debit_card']->format() }}</dd></div>
                <div><dt>Cartão de crédito</dt><dd data-ind="credit_card">{{ $r->receipts['credit_card']->format() }}</dd></div>
                <div @if ($r->receipts['refunds']->isPositive()) class="linha-saida" @endif><dt>Estornos (devolvido)</dt><dd data-ind="refunds">{{ $r->receipts['refunds']->format() }}</dd></div>
            </dl>
        </div>
        <div>
            <h4>Cartão (maquininhas)</h4>
            <p class="dica">Fora do faturamento. A taxa é estimada pela tabela cadastrada em Pagamentos.</p>
            <dl class="linhas">
                <div><dt>Acréscimo pago pelos clientes</dt><dd data-ind="card_surcharge">{{ $r->card['surcharge']->format() }}</dd></div>
                <div><dt>Taxa estimada das maquininhas</dt><dd data-ind="card_fee">{{ $r->card['fee']->format() }}</dd></div>
            </dl>
        </div>
        <div>
            <h4>Fora do faturamento</h4>
            <p class="dica">Não é dinheiro recebido.</p>
            <dl class="linhas">
                <div><dt>A receber no fim do período</dt><dd data-ind="receivable">{{ $r->receivable->format() }}</dd></div>
                <div><dt>Cobrado no período (entregas e ajustes)</dt><dd data-ind="charged">{{ $r->charged->format() }}</dd></div>
            </dl>
        </div>
    </div>
    {{-- D-42: vendas avulsas e despesas da loja; o faturamento acima segue sendo so o das OS (D-04). --}}
    <h4>Vendas e despesas da loja</h4>
    <dl class="resumo">
        <div><dt>Receita total (OS e vendas)</dt><dd data-ind="total_revenue">{{ $r->operations->totalRevenue->format() }}</dd></div>
        <div @if ($r->operations->netResult->isNegative()) data-tom="erro" @endif><dt>Lucro líquido</dt><dd data-ind="net_result">{{ $r->operations->netResult->format() }}</dd></div>
    </dl>
    <dl class="linhas">
        <div><dt>Vendas no balcão (pago na hora)</dt><dd data-ind="sales">{{ $r->operations->sales->format() }}</dd></div>
        <div><dt>Descontos dados nas vendas (já fora do valor vendido)</dt><dd data-ind="discounts">{{ $r->discounts['total']->format() }}</dd></div>
        @foreach ($r->discounts['sellers'] as $v)
            <div data-desconto-vendedor><dt>· por {{ $v['name'] }}</dt><dd>{{ $v['amount']->format() }}</dd></div>
        @endforeach
        <div><dt>Recebido de fiado</dt><dd data-ind="credit_received">{{ $r->operations->creditReceived->format() }}</dd></div>
        <div><dt>Fiado de vendas em aberto no fim do período (fora do faturamento)</dt><dd data-ind="credit_open">{{ $r->creditOpen->format() }}</dd></div>
        <div><dt>Custo das vendas</dt><dd data-ind="sales_cost">{{ $r->operations->salesCost->format() }}</dd></div>
        <div @if ($r->operations->expenses->isPositive()) class="linha-saida" @endif><dt>Despesas da loja</dt><dd data-ind="expenses">{{ $r->operations->expenses->format() }}</dd></div>
    </dl>
</section>

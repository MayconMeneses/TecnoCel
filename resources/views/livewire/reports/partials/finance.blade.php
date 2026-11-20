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
            <h4>Fora do faturamento</h4>
            <p class="dica">Não é dinheiro recebido.</p>
            <dl class="linhas">
                <div><dt>A receber no fim do período</dt><dd data-ind="receivable">{{ $r->receivable->format() }}</dd></div>
                <div><dt>Cobrado no período (entregas e ajustes)</dt><dd data-ind="charged">{{ $r->charged->format() }}</dd></div>
            </dl>
        </div>
    </div>
</section>

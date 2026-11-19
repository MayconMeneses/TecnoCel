<section class="cartao" aria-labelledby="rel-fin">
    <h3 id="rel-fin">Financeiro</h3>
    <table>
        <caption>Resultado do período (dinheiro que entrou e custos lançados)</caption>
        <tbody>
            <tr><th scope="row">Faturamento (recebido menos estornos)</th><td data-ind="revenue">{{ $r->result->revenue->format() }}</td></tr>
            <tr><th scope="row">Custos diretos</th><td data-ind="direct_cost">{{ $r->result->directCost->format() }}</td></tr>
            <tr><th scope="row">Custos de garantia</th><td data-ind="warranty_cost">{{ $r->result->warrantyCost->format() }}</td></tr>
            <tr><th scope="row">Resultado bruto</th><td data-ind="gross_result">{{ $r->result->grossResult->format() }}</td></tr>
        </tbody>
    </table>
    <table>
        <caption>Recebimentos por forma de pagamento</caption>
        <tbody>
            <tr><th scope="row">Dinheiro</th><td data-ind="cash">{{ $r->receipts['cash']->format() }}</td></tr>
            <tr><th scope="row">Pix</th><td data-ind="pix">{{ $r->receipts['pix']->format() }}</td></tr>
            <tr><th scope="row">Cartão de débito</th><td data-ind="debit_card">{{ $r->receipts['debit_card']->format() }}</td></tr>
            <tr><th scope="row">Cartão de crédito</th><td data-ind="credit_card">{{ $r->receipts['credit_card']->format() }}</td></tr>
            <tr><th scope="row">Estornos</th><td data-ind="refunds">{{ $r->receipts['refunds']->format() }}</td></tr>
        </tbody>
    </table>
    <table>
        <caption>Fora do faturamento (não é dinheiro recebido)</caption>
        <tbody>
            <tr><th scope="row">A receber no fim do período</th><td data-ind="receivable">{{ $r->receivable->format() }}</td></tr>
            <tr><th scope="row">Cobrado no período (fixado nas entregas e ajustes)</th><td data-ind="charged">{{ $r->charged->format() }}</td></tr>
        </tbody>
    </table>
</section>

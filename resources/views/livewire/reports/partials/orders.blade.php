<section class="cartao" aria-labelledby="rel-os">
    <h3 id="rel-os">Aparelhos e ordens de serviço</h3>
    <table>
        <caption>Contagens do período</caption>
        <tbody>
            <tr><th scope="row">Aparelhos recebidos (OS abertas no período)</th><td data-ind="received">{{ $r->counts['received'] }}</td></tr>
            <tr><th scope="row">Dos recebidos, retornos em garantia</th><td data-ind="received_returns">{{ $r->counts['received_returns'] }}</td></tr>
            <tr><th scope="row">Aparelhos entregues</th><td data-ind="delivered">{{ $r->counts['delivered'] }}</td></tr>
            <tr><th scope="row">Dos entregues, sem conserto</th><td data-ind="delivered_not_repaired">{{ $r->counts['delivered_not_repaired'] }}</td></tr>
            <tr><th scope="row">OS concluídas (primeira conclusão do conserto)</th><td data-ind="completed">{{ $r->counts['completed'] }}</td></tr>
            <tr><th scope="row">OS finalizadas sem conserto</th><td data-ind="finished_not_repaired">{{ $r->counts['finished_not_repaired'] }}</td></tr>
            <tr><th scope="row">OS canceladas</th><td data-ind="cancelled">{{ $r->counts['cancelled'] }}</td></tr>
            <tr><th scope="row">Clientes atendidos (trouxeram aparelho)</th><td data-ind="customers">{{ $r->customers }}</td></tr>
        </tbody>
    </table>
    <table>
        <caption>Posição no fim do período</caption>
        <tbody>
            <tr><th scope="row">OS em andamento no fim do período</th><td data-ind="in_progress">{{ $r->position['in_progress'] }}</td></tr>
            <tr><th scope="row">Paradas aguardando aprovação</th><td data-ind="awaiting_approval">{{ $r->position['awaiting_approval'] }}</td></tr>
            <tr><th scope="row">Paradas aguardando peça</th><td data-ind="awaiting_part">{{ $r->position['awaiting_part'] }}</td></tr>
        </tbody>
    </table>
</section>

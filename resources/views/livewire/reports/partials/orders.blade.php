<section class="cartao relatorio" aria-labelledby="rel-os">
    <header class="relatorio-cabeca">
        <h3 id="rel-os">Aparelhos e ordens de serviço</h3>
        <p class="dica">Cada número conta pela data do próprio fato.</p>
    </header>
    <dl class="resumo">
        <div><dt>Aparelhos recebidos</dt><dd data-ind="received">{{ $r->counts['received'] }}</dd></div>
        <div><dt>Aparelhos entregues</dt><dd data-ind="delivered">{{ $r->counts['delivered'] }}</dd></div>
        <div><dt>Consertos concluídos</dt><dd data-ind="completed">{{ $r->counts['completed'] }}</dd></div>
        <div><dt>Clientes atendidos</dt><dd data-ind="customers">{{ $r->customers }}</dd></div>
    </dl>
    <div class="relatorio-colunas">
        <div>
            <h4>Detalhes do período</h4>
            <dl class="linhas">
                <div><dt>Dos recebidos, retornos em garantia</dt><dd data-ind="received_returns">{{ $r->counts['received_returns'] }}</dd></div>
                <div><dt>Dos entregues, sem conserto</dt><dd data-ind="delivered_not_repaired">{{ $r->counts['delivered_not_repaired'] }}</dd></div>
                <div><dt>OS finalizadas sem conserto</dt><dd data-ind="finished_not_repaired">{{ $r->counts['finished_not_repaired'] }}</dd></div>
                <div><dt>OS canceladas</dt><dd data-ind="cancelled">{{ $r->counts['cancelled'] }}</dd></div>
            </dl>
        </div>
        <div>
            <h4>Posição no fim do período</h4>
            <dl class="linhas">
                <div><dt>OS em andamento</dt><dd data-ind="in_progress">{{ $r->position['in_progress'] }}</dd></div>
                <div @if ($r->position['awaiting_approval'] > 0) data-tom="atencao" @endif><dt>Paradas aguardando aprovação</dt><dd data-ind="awaiting_approval">{{ $r->position['awaiting_approval'] }}</dd></div>
                <div @if ($r->position['awaiting_part'] > 0) data-tom="atencao" @endif><dt>Paradas aguardando peça</dt><dd data-ind="awaiting_part">{{ $r->position['awaiting_part'] }}</dd></div>
            </dl>
        </div>
    </div>
</section>

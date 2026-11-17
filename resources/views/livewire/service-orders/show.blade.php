<div>
    <h1>Ordem de serviço {{ $order->protocol() }}</h1>
    <p><strong>Status: {{ $order->status->label() }}</strong></p>
    <section class="cartao">
        <h2>Cliente</h2>
        <p><a href="{{ route('clientes.show', ['customer' => $order->customer->public_id]) }}">{{ $order->customer->name }}</a></p>
        <p>Telefone: {{ $order->customer->phone }}</p>
    </section>
    <section class="cartao">
        <h2>Aparelho</h2>
        <p>Marca e modelo: {{ $order->device_brand }} {{ $order->device_model }}</p>
        <p>IMEI: {{ $order->device_imei ?? 'não informado' }}</p>
        <p>Cor: {{ $order->device_color ?? 'não informada' }}</p>
        <p>Condições físicas: {{ $order->physical_condition ?? 'não informadas' }}</p>
        <p>Acessórios recebidos: {{ $order->accessories ?? 'nenhum informado' }}</p>
        <p>Desbloqueio: {{ $order->lock_access_status->label() }}</p>
    </section>
    <section class="cartao">
        <h2>Atendimento</h2>
        <p>Defeito informado: {{ $order->reported_defect }}</p>
        <p>Entrada em {{ $order->received_at->timezone('America/Fortaleza')->format('d/m/Y H:i') }} (horário de Fortaleza)</p>
        <p>Prazo previsto: {{ $order->expected_at === null ? 'não definido' : $order->expected_at->timezone('America/Fortaleza')->format('d/m/Y') }}</p>
        <p>Recebido por: {{ $order->receivedBy->name }}</p>
    </section>
    <section class="cartao" aria-labelledby="titulo-historico">
        <h2 id="titulo-historico">Histórico</h2>
        <ol class="linha-do-tempo" data-timeline>
            <li>
                <strong>Recebida</strong>
                <span>{{ $order->received_at->timezone('America/Fortaleza')->format('d/m/Y H:i') }} por {{ $order->receivedBy->name }}</span>
            </li>
            @foreach ($events as $event)
                <li>
                    <strong>{{ \App\Domain\ServiceOrders\Enums\ServiceOrderTransition::tryFrom((string) $event->action)?->label() ?? $event->type->name }}</strong>
                    @if ($event->from_status !== null && $event->to_status !== null)
                        <span>{{ $event->from_status->label() }} → {{ $event->to_status->label() }}</span>
                    @endif
                    <span>{{ $event->occurred_at->timezone('America/Fortaleza')->format('d/m/Y H:i') }}@if ($event->actor !== null) por {{ $event->actor->name }}@endif</span>
                    @if ($event->reason !== null)
                        <span>Motivo: {{ $event->reason }}</span>
                    @endif
                </li>
            @endforeach
        </ol>
    </section>
    <div class="acoes">
        <a class="botao" href="{{ route('ordens.index') }}">Voltar à lista</a>
    </div>
</div>

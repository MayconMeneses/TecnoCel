<div>
    <h1>Ordem de serviço {{ $order->protocol() }}</h1>
    <p><strong>Status: {{ $order->status->label() }}</strong></p>
    @if ($order->outcome !== null)
        <p data-outcome>Desfecho: {{ $order->outcome->label() }}</p>
    @endif
    @if ($feedback !== '')
        <p class="aviso sucesso" role="status">{{ $feedback }}</p>
    @endif
    @error('os') <p class="erro" role="alert">{{ $message }}</p> @enderror
    @error('transition') <p class="erro" role="alert">{{ $message }}</p> @enderror
    @error('requestKey') <p class="erro" role="alert">{{ $message }}</p> @enderror
    <section class="cartao">
        <h2>Cliente</h2>
        @if ($canSeePersonalData)
            <p><a href="{{ route('clientes.show', ['customer' => $order->customer->public_id]) }}">{{ $order->customer->name }}</a></p>
            <p>Telefone: {{ $order->customer->phone }}</p>
        @else
            <p>{{ $order->customer->name }}</p>
        @endif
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
    <livewire:service-orders.attachments :order-id="$order->id" :key="'fotos-'.$order->id" />
    <section class="cartao" aria-labelledby="titulo-tecnico">
        <h2 id="titulo-tecnico">Técnico responsável</h2>
        <p data-technician>{{ $order->technician?->name ?? 'Nenhum técnico atribuído.' }}</p>
        @if ($canAssign)
            <form wire:submit="assign">
                <p>
                    <label for="technician">{{ $order->technician === null ? 'Atribuir técnico' : 'Trocar técnico' }}</label>
                    <select id="technician" wire:model="technicianId">
                        <option value="">Escolha um técnico</option>
                        @foreach ($technicians as $t)
                            <option value="{{ $t->id }}">{{ $t->name }}</option>
                        @endforeach
                    </select>
                    @error('technicianId') <span class="erro" role="alert">{{ $message }}</span> @enderror
                </p>
                <button type="submit">{{ $order->technician === null ? 'Atribuir técnico' : 'Trocar técnico' }}</button>
            </form>
            @if ($technicians->isEmpty())
                <p class="aviso" role="status">Nenhum técnico ativo na loja. Cadastre um usuário com o papel Técnico.</p>
            @endif
        @endif
    </section>
    <section class="cartao" aria-labelledby="titulo-diagnostico">
        <h2 id="titulo-diagnostico">Diagnóstico</h2>
        @if ($canRecordDiagnosis)
            <form wire:submit="saveDiagnosis">
                <p>
                    <label for="diagnosis">Diagnóstico</label>
                    <textarea id="diagnosis" rows="4" maxlength="2000" wire:model="diagnosis"></textarea>
                    @error('diagnosis') <span class="erro" role="alert">{{ $message }}</span> @enderror
                </p>
                <p>
                    <label for="planned-service">Serviço a realizar</label>
                    <textarea id="planned-service" rows="3" maxlength="1000" wire:model="plannedService"></textarea>
                    @error('plannedService') <span class="erro" role="alert">{{ $message }}</span> @enderror
                </p>
                <button type="submit">Salvar diagnóstico</button>
            </form>
        @else
            <p>Diagnóstico: {{ $order->diagnosis ?? 'ainda não registrado' }}</p>
            <p>Serviço a realizar: {{ $order->planned_service ?? 'ainda não registrado' }}</p>
        @endif
        @if ($canStartDiagnosis)
            <button type="button" wire:click="startDiagnosis">Iniciar diagnóstico</button>
        @elseif ($order->status === \App\Domain\ServiceOrders\Enums\ServiceOrderStatus::Received && $order->technician === null)
            <p class="aviso" role="status">Atribua um técnico antes de iniciar o diagnóstico.</p>
        @endif
    </section>
    {{-- A chave muda com a versao: depois de uma acao deste detalhe, o bloco de andamento remonta com a versao nova. --}}
    <livewire:service-orders.execution :order-id="$order->id" :key="'andamento-'.$order->id.'-'.$order->version" />
    <livewire:service-orders.delivery :order-id="$order->id" :key="'entrega-'.$order->id.'-'.$order->version" />
    @if ($canSeeWarranty && $order->kind === 'warranty_return')
        <livewire:warranty.claim-panel :order-id="$order->id" :key="'reclamacao-'.$order->id.'-'.$order->version" />
    @endif
    @if ($canSeeWarranty && $order->status === \App\Domain\ServiceOrders\Enums\ServiceOrderStatus::Delivered)
        <livewire:service-orders.warranty-panel :order-id="$order->id" :key="'garantia-'.$order->id" />
    @endif
    @if ($canOpenReturn)
        <livewire:warranty.open-return :order-id="$order->id" :key="'abrir-retorno-'.$order->id" />
    @endif
    @if ($canSeePayments)
        <livewire:finance.payments :order-id="$order->id" :key="'pagamentos-'.$order->id.'-'.$order->version" />
    @endif
    @if ($canAdjust)
        <livewire:finance.adjustments :order-id="$order->id" :key="'ajustes-'.$order->id" />
    @endif
    @if ($canSeeCosts)
        <livewire:finance.costs :order-id="$order->id" :key="'custos-'.$order->id" />
    @endif
    <section class="cartao" aria-labelledby="titulo-historico">
        <h2 id="titulo-historico">Histórico</h2>
        <ol class="linha-do-tempo" data-timeline>
            <li>
                <strong>Recebida</strong>
                <span>{{ $order->received_at->timezone('America/Fortaleza')->format('d/m/Y H:i') }} por {{ $order->receivedBy->name }}</span>
            </li>
            @foreach ($events as $event)
                <li>
                    <strong>{{ \App\Domain\ServiceOrders\Enums\ServiceOrderTransition::tryFrom((string) $event->action)?->label() ?? match ($event->type) {
                        \App\Domain\ServiceOrders\Enums\ServiceOrderEventType::Assigned => 'Técnico atribuído',
                        \App\Domain\ServiceOrders\Enums\ServiceOrderEventType::DiagnosisSaved => 'Diagnóstico registrado',
                        default => $event->type->name,
                    } }}</strong>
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
        @if ($canQuote)
            <a class="botao" href="{{ route('ordens.orcamento', ['order' => $order->public_id]) }}">Orçamento</a>
        @endif
        <a class="botao" href="{{ route('ordens.index') }}">Voltar à lista</a>
    </div>
</div>

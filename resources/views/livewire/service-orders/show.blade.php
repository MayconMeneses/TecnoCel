<div>
    @php($S = \App\Domain\ServiceOrders\Enums\ServiceOrderStatus::class)
    {{-- D-49: o essencial no topo (resumo e acoes da etapa atual); o resto fica recolhido em "detalhes", aberto so quando
         precisar. wire:ignore.self guarda o aberto/fechado de cada bloco quando a tela se atualiza depois de uma acao. --}}
    <x-titulo icone="ordens">Ordem de serviço {{ $order->protocol() }}</x-titulo>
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
    <section class="cartao" aria-labelledby="titulo-resumo" data-resumo>
        <h2 id="titulo-resumo">Resumo</h2>
        @if ($canSeePersonalData)
            <p>Cliente: <a href="{{ route('clientes.show', ['customer' => $order->customer->public_id]) }}">{{ $order->customer->name }}</a></p>
            <p>Telefone: {{ $order->customer->phone }}</p>
        @else
            <p>Cliente: {{ $order->customer->name }}</p>
        @endif
        <p>Aparelho: {{ $order->device_brand }} {{ $order->device_model }}@if ($order->device_storage) {{ $order->device_storage }}@endif @if ($order->device_type) <span class="dica">· {{ $order->device_type->label() }}</span>@endif</p>
        <p>Defeito: {{ $order->reported_defect }}</p>
        @if ($order->planned_service !== null)
            <p>Serviço a realizar: {{ $order->planned_service }}</p>
        @endif
        @if ($order->expected_at !== null)
            <p data-entrega>Entrega combinada: {{ \App\Domain\ServiceOrders\DeliverySlot::label($order->expected_at) }}</p>
        @endif
        <p>Técnico: <span data-technician>{{ $order->technician?->name ?? 'Nenhum técnico atribuído.' }}</span></p>
    </section>
    <livewire:service-orders.schedule :order-id="$order->id" :key="'marcar-entrega-'.$order->id.'-'.$order->version" />
    <livewire:service-orders.intake-receipt :order-id="$order->id" :key="'comprovante-'.$order->id.'-'.$order->version" />
    <livewire:service-orders.tracking-link :order-id="$order->id" :key="'acompanhar-'.$order->id.'-'.$order->version" />

    @if ($canAssign && $order->technician === null)
        <section class="cartao" wire:key="acao-tecnico" aria-labelledby="titulo-tecnico">
            <h2 id="titulo-tecnico">Técnico responsável</h2>
            @include('livewire.service-orders.partials.assign-form')
        </section>
    @endif
    @if ($canStartDiagnosis || $canRecordDiagnosis || ($order->status === $S::Received && $order->technician === null))
        <section class="cartao" wire:key="acao-diagnostico" aria-labelledby="titulo-diagnostico">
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
                    <button type="submit"><x-icone nome="salvar" />Salvar diagnóstico</button>
                </form>
            @endif
            @if ($canStartDiagnosis)
                <button type="button" wire:click="startDiagnosis"><x-icone nome="play" />Iniciar diagnóstico</button>
            @elseif ($order->status === $S::Received && $order->technician === null)
                <p class="aviso" role="status">Atribua um técnico antes de iniciar o diagnóstico.</p>
            @endif
        </section>
    @endif
    {{-- A chave muda com a versao: depois de uma acao deste detalhe, o bloco de andamento remonta com a versao nova. --}}
    <livewire:service-orders.unlock-secret-panel :order-id="$order->id" :key="'desbloqueio-'.$order->id.'-'.$order->version" />
    <livewire:service-orders.execution :order-id="$order->id" :key="'andamento-'.$order->id.'-'.$order->version" />
    <livewire:service-orders.delivery :order-id="$order->id" :key="'entrega-'.$order->id.'-'.$order->version" />
    @if ($canSeeWarranty && $order->kind === 'warranty_return')
        <livewire:warranty.claim-panel :order-id="$order->id" :key="'reclamacao-'.$order->id.'-'.$order->version" />
    @endif
    @if ($canSeeWarranty && $order->status === $S::Delivered)
        <livewire:service-orders.warranty-panel :order-id="$order->id" :key="'garantia-'.$order->id" />
    @endif
    @if ($canOpenReturn)
        <livewire:warranty.open-return :order-id="$order->id" :key="'abrir-retorno-'.$order->id" />
    @endif
    @if ($paymentsOnTop)
        <livewire:finance.payments :order-id="$order->id" :key="'pagamentos-'.$order->id.'-'.$order->version" />
    @endif
    <div class="acoes">
        @if ($canQuote)
            <a class="botao" href="{{ route('ordens.orcamento', ['order' => $order->public_id]) }}">Orçamento</a>
        @endif
        <a class="botao" href="{{ route('ordens.index') }}">Voltar à lista</a>
    </div>

    <h2>Mais informações (opcional)</h2>
    <details class="mais-detalhes" wire:ignore.self wire:key="extra-dados" data-extra="dados">
        <summary>Ver dados completos do cliente e do aparelho</summary>
        <p>IMEI: {{ $order->device_imei ?? 'não informado' }}</p>
        <p>Cor: {{ $order->device_color ?? 'não informada' }}</p>
        <p>Condições físicas: {{ $order->physical_condition ?? 'não informadas' }}</p>
        <p>Acessórios recebidos: {{ $order->accessories ?? 'nenhum informado' }}</p>
        <p>Desbloqueio: {{ $order->lock_access_status->label() }}</p>
        <p>Entrada em {{ $order->received_at->timezone('America/Fortaleza')->format('d/m/Y H:i') }} (horário de Fortaleza)</p>
        <p>Entrega combinada: {{ $order->expected_at === null ? 'não marcada' : \App\Domain\ServiceOrders\DeliverySlot::label($order->expected_at) }}</p>
        <p>Recebido por: {{ $order->receivedBy->name }}</p>
        @unless ($canRecordDiagnosis)
            <p>Diagnóstico: {{ $order->diagnosis ?? 'ainda não registrado' }}</p>
        @endunless
    </details>
    @if ($canAssign && $order->technician !== null)
        <details class="mais-detalhes" wire:ignore.self wire:key="extra-tecnico" data-extra="tecnico">
            <summary>Trocar técnico</summary>
            @include('livewire.service-orders.partials.assign-form')
        </details>
    @endif
    @if ($canSeePayments && ! $paymentsOnTop)
        <details class="mais-detalhes" wire:ignore.self wire:key="extra-pagamentos" data-extra="pagamentos">
            <summary>Ver pagamentos (só depois do orçamento aprovado)</summary>
            <livewire:finance.payments :order-id="$order->id" :key="'pagamentos-'.$order->id.'-'.$order->version" />
        </details>
    @endif
    <details class="mais-detalhes" wire:ignore.self wire:key="extra-fotos" data-extra="fotos">
        <summary>Ver fotos</summary>
        <livewire:service-orders.attachments :order-id="$order->id" :key="'fotos-'.$order->id" />
    </details>
    @if ($canAdjust || $canSeeCosts)
        <details class="mais-detalhes" wire:ignore.self wire:key="extra-financeiro" data-extra="financeiro">
            <summary>Ver ajustes de cobrança e custos</summary>
            @if ($canAdjust)
                <livewire:finance.adjustments :order-id="$order->id" :key="'ajustes-'.$order->id" />
            @endif
            @if ($canSeeCosts)
                <livewire:finance.costs :order-id="$order->id" :key="'custos-'.$order->id" />
            @endif
        </details>
    @endif
    <details class="mais-detalhes" wire:ignore.self wire:key="extra-historico" data-extra="historico">
        <summary>Ver histórico</summary>
        <section aria-labelledby="titulo-historico">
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
                            \App\Domain\ServiceOrders\Enums\ServiceOrderEventType::DeliveryScheduled => 'Entrega marcada',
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
    </details>
</div>

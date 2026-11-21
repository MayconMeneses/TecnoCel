<?php

namespace App\Livewire\ServiceOrders;

use App\Domain\Finance\Models\Payment;
use App\Domain\Finance\Models\ServiceOrderCost;
use App\Domain\Finance\OrderBalanceCalculator;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Actions\AssignTechnician;
use App\Domain\ServiceOrders\Actions\ListAssignableTechnicians;
use App\Domain\ServiceOrders\Actions\RecordDiagnosis;
use App\Domain\ServiceOrders\Actions\StartDiagnosis;
use App\Domain\ServiceOrders\Enums\ServiceOrderOutcome;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus;
use App\Domain\ServiceOrders\Exceptions\StaleServiceOrderException;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\ServiceOrders\Models\ServiceOrderEvent;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Detalhe da OS: recebimento, tecnico responsavel, diagnostico e linha do tempo. A tela valida, chama a Action e
 * mostra o resultado (sem regra de negocio). Ids, versao e chave de operacao sao travados contra adulteracao; OS que o
 * usuario nao pode ver responde 404 (nao confirma que existe).
 */
#[Layout('layouts.app')]
#[Title('Ordem de serviço')]
final class Show extends Component
{
    #[Locked]
    public int $orderId;

    /** Versao da OS no momento em que a tela foi carregada ou da ultima acao propria (concorrencia otimista, 409). */
    #[Locked]
    public int $loadedVersion = 0;

    #[Locked]
    public string $requestKey = '';

    public string $technicianId = '';

    public string $diagnosis = '';

    public string $plannedService = '';

    public string $feedback = '';

    public function mount(ServiceOrder $order): void
    {
        $os = $this->ordemVisivel($order->id);
        $this->orderId = $os->id;
        $this->loadedVersion = $os->version;
        $this->requestKey = bin2hex(random_bytes(16));
        $this->technicianId = (string) ($os->assigned_technician_id ?? '');
        $this->diagnosis = $os->diagnosis ?? '';
        $this->plannedService = $os->planned_service ?? '';
    }

    public function assign(AssignTechnician $acao): void
    {
        $this->executar(fn (User $u): ServiceOrder => $acao->handle($u, $this->orderId, (int) $this->technicianId, $this->loadedVersion, $this->requestKey), 'Técnico atribuído.');
    }

    public function startDiagnosis(StartDiagnosis $acao): void
    {
        $this->executar(fn (User $u): ServiceOrder => $acao->handle($u, $this->orderId, $this->loadedVersion, $this->requestKey), 'Diagnóstico iniciado.');
    }

    public function saveDiagnosis(RecordDiagnosis $acao): void
    {
        $this->executar(fn (User $u): ServiceOrder => $acao->handle($u, $this->orderId, $this->diagnosis, $this->plannedService, $this->loadedVersion, $this->requestKey), 'Diagnóstico salvo.');
    }

    public function render(ListAssignableTechnicians $tecnicos): View
    {
        $ator = $this->ator();
        $os = $this->ordemVisivel($this->orderId);
        $os->load(['customer', 'receivedBy', 'technician']);
        $fechada = in_array($os->status, [ServiceOrderStatus::ReadyForPickup, ServiceOrderStatus::Delivered, ServiceOrderStatus::Cancelled], true);
        $podeAtribuir = ! $fechada && Gate::allows('assign', $os);
        $podeDiagnosticar = Gate::allows('recordDiagnosis', $os);
        $vePagamentos = Gate::allows('viewAny', [Payment::class, $os]);

        return view('livewire.service-orders.show', [
            'order' => $os,
            'events' => ServiceOrderEvent::query()->with('actor')->where('service_order_id', $os->id)->orderBy('occurred_at')->orderBy('id')->get(),
            'canAssign' => $podeAtribuir,
            'technicians' => $podeAtribuir ? $tecnicos->handle() : collect(),
            'canStartDiagnosis' => $podeDiagnosticar && $os->status === ServiceOrderStatus::Received && $os->assigned_technician_id !== null,
            'canRecordDiagnosis' => $podeDiagnosticar && $os->status === ServiceOrderStatus::InDiagnosis,
            'canQuote' => $ator->hasPermission(Permission::QuoteView),
            'canSeeCosts' => Gate::allows('viewAny', [ServiceOrderCost::class, $os]),
            'canSeePayments' => $vePagamentos,
            // D-49: pagamentos no alto so quando a OS ja recebe dinheiro (orcamento aprovado) ou tem lancamento; antes, recolhidos.
            'paymentsOnTop' => $vePagamentos && (OrderBalanceCalculator::for($os)->acceptsMoney || Payment::query()->where('service_order_id', $os->id)->exists()),
            'canSeeWarranty' => $ator->hasPermission(Permission::WarrantyView),
            'canOpenReturn' => $ator->hasPermission(Permission::WarrantyReturnOpen) && $os->kind === 'standard'
                && $os->status === ServiceOrderStatus::Delivered && $os->outcome === ServiceOrderOutcome::Repaired,
            'canAdjust' => Gate::allows('adjust', [Payment::class, $os]),
            // Tecnico (sem ver todas as OS) ve so o nome do cliente: sem telefone e sem link para o cadastro.
            'canSeePersonalData' => $ator->hasPermission(Permission::ServiceOrderViewAll),
        ]);
    }

    /** @param  callable(User): ServiceOrder  $acao */
    private function executar(callable $acao, string $mensagem): void
    {
        $this->feedback = '';
        $this->resetErrorBag();
        $this->ordemVisivel($this->orderId);
        try {
            $os = $acao($this->ator());
        } catch (StaleServiceOrderException) {
            $this->addError('os', 'A ordem foi alterada por outra pessoa. Recarregue a página e confira o estado atual antes de continuar.');

            return;
        }
        $this->loadedVersion = $os->version;
        $this->requestKey = bin2hex(random_bytes(16));
        $this->diagnosis = $os->diagnosis ?? $this->diagnosis;
        $this->plannedService = $os->planned_service ?? $this->plannedService;
        $this->feedback = $mensagem;
    }

    private function ator(): User
    {
        $ator = auth()->user();
        abort_unless($ator instanceof User, 403);

        return $ator;
    }

    private function ordemVisivel(int $id): ServiceOrder
    {
        $os = ServiceOrder::query()->findOrFail($id);
        abort_unless(Gate::allows('view', $os), 404);

        return $os;
    }
}

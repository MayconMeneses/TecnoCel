<?php

namespace App\Livewire\ServiceOrders;

use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Actions\RecordExecutionStep;
use App\Domain\ServiceOrders\AvailableTransitions;
use App\Domain\ServiceOrders\Enums\ServiceOrderTransition;
use App\Domain\ServiceOrders\Exceptions\StaleServiceOrderException;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\ServiceOrders\ServiceOrderTransitions;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Andamento da OS (lote 2.7): botoes de execucao com motivo. Mostra so as acoes que o usuario pode fazer no estado
 * atual; a Action e o motor refazem a autorizacao e as regras. Id, versao e chave de operacao travados; depois de
 * cada passo a pagina recarrega para todos os blocos verem o estado novo.
 */
final class Execution extends Component
{
    #[Locked]
    public int $orderId;

    /** Versao da OS quando o bloco foi montado: se outra pessoa mudar a OS, o passo recebe 409 (OS-D12). */
    #[Locked]
    public int $loadedVersion = 0;

    #[Locked]
    public string $requestKey = '';

    public string $reason = '';

    /** D-105: acao que pede motivo e foi tocada; o campo do motivo so aparece para ela. */
    public string $chosen = '';

    public function mount(int $orderId): void
    {
        $this->orderId = $orderId;
        $this->loadedVersion = $this->ordem()->version;
        $this->requestKey = bin2hex(random_bytes(16));
    }

    public function choose(string $action): void
    {
        $this->resetErrorBag();
        $this->reason = '';
        $this->chosen = $action;
    }

    public function run(string $action, RecordExecutionStep $passo): void
    {
        $this->resetErrorBag();
        $acao = ServiceOrderTransition::tryFrom($action);
        if ($acao === null) {
            $this->addError('transition', 'Esta ação não está disponível aqui.');

            return;
        }
        $this->ordem();
        $this->chosen = ServiceOrderTransitions::for($acao)->reasonRequired ? $acao->value : '';
        try {
            $os = $passo->handle($this->ator(), $this->orderId, $acao, $this->reason, $this->loadedVersion, $this->requestKey);
        } catch (StaleServiceOrderException) {
            $this->addError('os', 'A ordem foi alterada por outra pessoa. Recarregue a página e confira o estado atual antes de continuar.');

            return;
        }
        session()->flash('execution_status', "Registrado: {$acao->label()}.");
        $this->redirectRoute('ordens.show', ['order' => $os->public_id]);
    }

    public function render(): View
    {
        $acoes = AvailableTransitions::among($this->ator(), $this->ordem(), RecordExecutionStep::ACOES);

        return view('livewire.service-orders.execution', [
            'actions' => array_map(fn (ServiceOrderTransition $a): array => [
                'value' => $a->value,
                'label' => $a->label(),
                'reasonRequired' => ServiceOrderTransitions::for($a)->reasonRequired,
                'confirm' => match ($a) {
                    ServiceOrderTransition::Cancel => 'Cancelar esta ordem? O cancelamento não pode ser desfeito.',
                    ServiceOrderTransition::ReturnUnrepaired => 'Devolver sem conserto? A ordem segue para retirada sem valor cobrado.',
                    default => null,
                },
            ], $acoes),
        ]);
    }

    private function ator(): User
    {
        $ator = auth()->user();
        abort_unless($ator instanceof User, 403);

        return $ator;
    }

    private function ordem(): ServiceOrder
    {
        $os = ServiceOrder::query()->findOrFail($this->orderId);
        abort_unless(Gate::allows('view', $os), 404);

        return $os;
    }
}

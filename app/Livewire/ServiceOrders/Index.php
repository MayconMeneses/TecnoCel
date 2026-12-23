<?php

namespace App\Livewire\ServiceOrders;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Actions\BuildServiceOrderBoard;
use App\Domain\ServiceOrders\Actions\SearchServiceOrders;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\Settings\Models\StoreSettings;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Ordens de serviço')]
final class Index extends Component
{
    use WithPagination;

    public string $search = '';

    // Filtros no endereco (D-35): o painel leva direto para uma etapa (?status=...) ou para a fila (?assignment=none).
    #[Url(except: '')]
    public string $status = '';

    #[Url(except: '')]
    public string $assignment = '';

    // D-47: o quadro e a tela padrao; "lista" abre a lista com busca e filtros. No celular uma coluna por vez (aba).
    #[Url(except: 'quadro')]
    public string $view = 'quadro';

    #[Url(except: 'pendentes')]
    public string $coluna = 'pendentes';

    public function mount(): void
    {
        Gate::authorize('viewAny', ServiceOrder::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedAssignment(): void
    {
        $this->resetPage();
    }

    public function render(SearchServiceOrders $busca, BuildServiceOrderBoard $quadro): View
    {
        $ator = auth()->user();
        abort_unless($ator instanceof User, 403);

        $podeAtribuir = $ator->hasPermission(Permission::ServiceOrderAssign);
        // Link do painel com filtro (?status= ou ?assignment=) abre direto a lista filtrada.
        $mostrarQuadro = $this->view !== 'lista' && $this->status === '' && $this->assignment === '';
        if (! array_key_exists($this->coluna, BuildServiceOrderBoard::COLUNAS)) {
            $this->coluna = 'pendentes';
        }

        return view('livewire.service-orders.index', [
            'board' => $mostrarQuadro ? $quadro->handle($ator, CarbonImmutable::now()) : null,
            'orders' => $mostrarQuadro ? null : $busca->handle($ator, mb_substr($this->search, 0, 120), $this->status === '' ? null : $this->status, semTecnico: $podeAtribuir && $this->assignment === 'none'),
            'statuses' => ServiceOrderStatus::cases(),
            'canCreate' => $ator->hasPermission(Permission::ServiceOrderCreate),
            'canAssign' => $podeAtribuir,
            'labels' => StoreSettings::query()->first()?->order_label_size !== null,
        ]);
    }
}

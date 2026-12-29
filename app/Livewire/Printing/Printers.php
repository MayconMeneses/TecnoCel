<?php

namespace App\Livewire\Printing;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\Printing\Actions\SaveDevice;
use App\Domain\Printing\Models\PrintDevice;
use App\Domain\Printing\Models\PrintJob;
use App\Domain\Printing\QueuePrint;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Impressora de cupom do balcao (D-114): cadastro, ligacao com este computador e folha de teste. */
#[Layout('layouts.app')]
#[Title('Impressora de cupom')]
final class Printers extends Component
{
    #[Locked]
    public ?string $editing = null;

    public string $name = '';

    public string $connection = 'serial';

    public string $charset = 'plain';

    public bool $nativeQr = false;

    public bool $opensDrawer = false;

    public bool $autoOrders = true;

    public bool $autoSales = true;

    public string $printerMessage = '';

    public function mount(): void
    {
        Gate::authorize(Permission::PrinterConfigure->value);
    }

    public function edit(string $id): void
    {
        $d = $this->device($id);
        $this->resetErrorBag();
        $this->fill(['editing' => $d->public_id, 'name' => $d->name, 'connection' => $d->connection, 'charset' => $d->charset, 'nativeQr' => $d->native_qr, 'opensDrawer' => $d->opens_drawer, 'autoOrders' => $d->auto_orders, 'autoSales' => $d->auto_sales]);
    }

    public function save(SaveDevice $gravar): void
    {
        $this->resetErrorBag();
        $d = $gravar->handle($this->ator(), $this->editing, $this->name, $this->connection, $this->charset, $this->nativeQr, $this->opensDrawer, $this->autoOrders, $this->autoSales);
        $this->reset('editing', 'name', 'connection', 'charset', 'nativeQr', 'opensDrawer', 'autoOrders', 'autoSales');
        $this->printerMessage = 'Impressora '.$d->name.' salva. Agora ligue ela neste computador.';
    }

    public function test(string $id): void
    {
        Gate::authorize(Permission::PrinterConfigure->value);
        QueuePrint::test($this->device($id), $this->ator()->id);
        $this->printerMessage = 'Folha de teste na fila. Ela sai no computador ligado à impressora.';
    }

    private function ator(): User
    {
        $ator = auth()->user();
        abort_unless($ator instanceof User, 403);

        return $ator;
    }

    private function device(string $id): PrintDevice
    {
        return PrintDevice::query()->where('public_id', $id)->whereNull('archived_at')->firstOrFail();
    }

    public function render(): View
    {
        return view('livewire.printing.printers', ['devices' => PrintDevice::query()->whereNull('archived_at')->orderBy('name')->get(), 'jobs' => PrintJob::query()->orderByDesc('id')->limit(10)->get(),
            'charsets' => SaveDevice::LETRAS, 'connections' => SaveDevice::LIGACOES]);
    }
}

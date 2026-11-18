<?php

use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Http\Controllers\AttachmentDownloadController;
use App\Livewire\ServiceOrders\ChooseCustomer;
use App\Livewire\ServiceOrders\Form as ServiceOrderForm;
use App\Livewire\ServiceOrders\Index as ServiceOrderIndex;
use App\Livewire\ServiceOrders\Show as ServiceOrderShow;
use Illuminate\Support\Facades\Route;

// Ordens de servico (lote 2.1). Identificador na URL e o public_id (uuid); a loja vem da sessao, nunca da URL.
Route::middleware(['auth', 'password.change'])->group(function () {
    Route::livewire('/ordens', ServiceOrderIndex::class)->middleware('can:viewAny,'.ServiceOrder::class)->name('ordens.index');
    Route::livewire('/ordens/nova', ChooseCustomer::class)->middleware('can:service_order.create')->name('ordens.nova');
    Route::livewire('/clientes/{customer}/ordens/nova', ServiceOrderForm::class)->whereUuid('customer')->middleware('can:service_order.create')->name('ordens.abrir');
    Route::livewire('/ordens/{order}', ServiceOrderShow::class)->whereUuid('order')->middleware('can:viewAny,'.ServiceOrder::class)->name('ordens.show');
});

// Download de foto da OS (lote 2.3): link assinado de 5 min (adulterado ou vencido = 403) + sessao + Policy; sem cache.
Route::get('/anexos/{attachment}', AttachmentDownloadController::class)->whereUuid('attachment')
    ->middleware(['signed', 'auth', 'password.change', 'throttle:120,1', 'can:attachment.view'])->name('anexos.baixar');

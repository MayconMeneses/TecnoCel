<?php

use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Http\Controllers\AttachmentDownloadController;
use App\Http\Controllers\IntakeReceiptController;
use App\Http\Controllers\OrderLabelController;
use App\Http\Controllers\RepairWarrantyTermController;
use App\Http\Controllers\UpcomingDeliveriesController;
use App\Http\Middleware\ReadOnlySession;
use App\Livewire\ServiceOrders\ChooseCustomer;
use App\Livewire\ServiceOrders\Form as ServiceOrderForm;
use App\Livewire\ServiceOrders\Index as ServiceOrderIndex;
use App\Livewire\ServiceOrders\Show as ServiceOrderShow;
use App\Livewire\Warranty\Index as WarrantyIndex;
use Illuminate\Support\Facades\Route;

// Ordens de servico (lote 2.1). Identificador na URL e o public_id (uuid); a loja vem da sessao, nunca da URL.
Route::middleware(['auth', 'password.change'])->group(function () {
    Route::livewire('/ordens', ServiceOrderIndex::class)->middleware('can:viewAny,'.ServiceOrder::class)->name('ordens.index');
    Route::livewire('/ordens/nova', ChooseCustomer::class)->middleware('can:service_order.create')->name('ordens.nova');
    // D-77: entregas com hora marcada (JSON) para o aviso no topo das telas.
    Route::get('/ordens/entregas-proximas', UpcomingDeliveriesController::class)->middleware([ReadOnlySession::class, 'can:viewAny,'.ServiceOrder::class, 'throttle:60,1,entregas'])->name('ordens.entregas');
    Route::livewire('/clientes/{customer}/ordens/nova', ServiceOrderForm::class)->whereUuid('customer')->middleware('can:service_order.create')->name('ordens.abrir');
    Route::livewire('/ordens/{order}', ServiceOrderShow::class)->whereUuid('order')->middleware('can:viewAny,'.ServiceOrder::class)->name('ordens.show');
    // D-66: termo de garantia do conserto (PDF) e a aba Garantias com a pesquisa.
    Route::get('/ordens/{order}/termo-garantia', RepairWarrantyTermController::class)->whereUuid('order')->middleware('throttle:60,1')->name('ordens.termo');
    // D-101: comprovante de entrada em PDF.
    Route::get('/ordens/{order}/comprovante-entrada', IntakeReceiptController::class)->whereUuid('order')->middleware('throttle:60,1')->name('ordens.comprovante');
    // D-104: etiqueta com QR Code, se a loja ligou.
    Route::get('/ordens/{order}/etiqueta', OrderLabelController::class)->whereUuid('order')->middleware('throttle:60,1')->name('ordens.etiqueta');
    Route::livewire('/garantias', WarrantyIndex::class)->middleware('can:warranty.view')->name('garantias.index');
});

// Download de foto da OS (lote 2.3): link assinado de 5 min (adulterado ou vencido = 403) + sessao + Policy; sem cache.
Route::get('/anexos/{attachment}', AttachmentDownloadController::class)->whereUuid('attachment')
    ->middleware(['signed', 'auth', 'password.change', 'throttle:120,1', 'can:attachment.view'])->name('anexos.baixar');

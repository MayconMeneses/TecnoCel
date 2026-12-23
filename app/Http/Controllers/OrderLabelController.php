<?php

namespace App\Http\Controllers;

use App\Domain\ServiceOrders\Labels\OrderLabelPdf;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\Settings\Models\StoreSettings;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/** Etiqueta do aparelho (D-104). OS de outra loja ou recurso desligado: 404; quem ve a OS mas nao atende no balcao: 403. */
final class OrderLabelController extends Controller
{
    public function __invoke(string $order, OrderLabelPdf $etiqueta): Response
    {
        $os = ServiceOrder::query()->where('public_id', $order)->first();
        $tamanho = StoreSettings::query()->first()?->order_label_size;
        abort_if($os === null || $tamanho === null || ! Gate::allows('view', $os), 404);
        abort_unless(Gate::allows('intakeReceipt', $os), 403);

        return response($etiqueta->render($os, $tamanho), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.OrderLabelPdf::fileName($os).'"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Domain\ServiceOrders\Intake\IntakeReceiptPdf;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Baixa o comprovante de entrada (D-101). A OS vem pelo public_id dentro da loja da sessao: fora da visao do ator ou de
 * outra loja, 404; quem ve a OS mas nao atende no balcao, 403.
 */
final class IntakeReceiptController extends Controller
{
    public function __invoke(Request $request, string $order, IntakeReceiptPdf $comprovante): Response
    {
        $os = ServiceOrder::query()->with(['customer', 'receivedBy'])->where('public_id', $order)->first();
        abort_if($os === null || ! Gate::allows('view', $os), 404);
        abort_unless(Gate::allows('intakeReceipt', $os), 403);

        return response($comprovante->render($os), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.IntakeReceiptPdf::fileName($os).'"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}

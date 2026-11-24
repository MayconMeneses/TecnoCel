<?php

namespace App\Http\Controllers;

use App\Domain\Finance\Enums\SaleKind;
use App\Domain\Finance\Models\StoreSale;
use App\Domain\Finance\WarrantyTermPdf;
use App\Domain\Identity\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Baixa o termo de garantia (PDF) de uma venda de aparelho (D-56). Quem registra venda (sale.record) pode baixar; a
 * venda e procurada pelo public_id dentro da loja da sessao (outra loja, outro tipo de venda ou venda anulada: 404).
 */
final class WarrantyTermController extends Controller
{
    public function __invoke(Request $request, string $sale, WarrantyTermPdf $termo): Response
    {
        /** @var User $user */
        $user = $request->user();
        Gate::forUser($user)->authorize('viewAny', StoreSale::class);
        $venda = StoreSale::query()->with('customer')->where('public_id', $sale)->first();
        abort_if($venda === null || $venda->kind !== SaleKind::Device || $venda->voided_at !== null, 404);

        return response($termo->render($venda), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.WarrantyTermPdf::fileName($venda).'"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}

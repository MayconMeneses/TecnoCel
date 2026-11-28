<?php

namespace App\Http\Controllers;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\Warranty\Models\Warranty;
use App\Domain\Warranty\RepairWarrantyTermPdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Baixa o termo de garantia do conserto (D-66). Pede garantia.view e os valores da OS (service_order.view_values): o
 * termo traz os precos, entao o tecnico sem valores nao baixa. A OS vem pelo public_id dentro da loja da sessao; sem
 * garantia (nao entregue ou nao consertada), outra loja ou OS fora da visao do ator: 404.
 */
final class RepairWarrantyTermController extends Controller
{
    public function __invoke(Request $request, string $order, RepairWarrantyTermPdf $termo): Response
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->hasPermission(Permission::WarrantyView) && $user->hasPermission(Permission::ServiceOrderViewValues), 403);
        $os = ServiceOrder::query()->with('customer')->where('public_id', $order)->first();
        abort_if($os === null || ! Gate::forUser($user)->allows('view', $os), 404);
        abort_unless(Warranty::query()->where('service_order_id', $os->id)->exists(), 404);

        return response($termo->render($os), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.RepairWarrantyTermPdf::fileName($os).'"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}

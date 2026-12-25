<?php

namespace App\Http\Controllers\Platform;

use App\Domain\Stores\Actions\ProvisionStore;
use App\Domain\Stores\Data\ProvisionRequest;
use App\Domain\Stores\ProvisionConflictException;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * POST /platform/stores (PLATFORM_API.md 3.1). Chega ja autenticado por VerifyPlatformSignature; fora do grupo web
 * (sem sessao, cookie nem CSRF). A senha temporaria vai so na resposta, nunca para log ou banco (so o hash).
 */
final class ProvisionStoreController extends Controller
{
    public function __invoke(Request $request, ProvisionStore $provision): JsonResponse
    {
        $dados = json_decode($request->getContent(), true, 8);
        [$pedido, $erros] = ProvisionRequest::from(is_array($dados) ? $dados : []);
        if ($pedido === null) {
            return response()->json(['message' => 'Dados invalidos.', 'errors' => $erros], 422);
        }

        try {
            $resultado = $provision->handle($pedido);
        } catch (ProvisionConflictException $e) {
            return response()->json(['message' => $e->getMessage(), 'code' => $e->reason], 409);
        }

        return response()->json(
            ['storeId' => $resultado->storeId, 'temporaryPassword' => $resultado->temporaryPassword,
                'activationToken' => $resultado->activationToken, 'accessCreatedAt' => $resultado->accessCreatedAt],
            $resultado->created ? 201 : 200,
            ['Cache-Control' => 'no-store'],
        );
    }
}

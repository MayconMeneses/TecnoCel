<?php

namespace App\Http\Controllers\Platform;

use App\Domain\Stores\Actions\DeleteLinkedStore;
use App\Domain\Stores\Data\PlatformInput;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

/**
 * POST /platform/stores/delete (D-95, PLATFORM_API.md 3.1.1), ja autenticado por VerifyPlatformSignature. A assinatura
 * nao cobre o endereco; por isso o corpo assinado precisa dizer "action": "delete-store".
 */
final class DeleteStoreController extends Controller
{
    public function __invoke(Request $request, DeleteLinkedStore $delete): JsonResponse
    {
        $dados = json_decode($request->getContent(), true, 4);
        $cliente = is_array($dados) ? ($dados['clientId'] ?? null) : null;
        $operador = is_array($dados) && is_string($dados['operator'] ?? null) ? $dados['operator'] : '';
        $excluida = is_array($dados) ? ($dados['storeId'] ?? null) : null;
        if (! is_int($cliente) || $cliente < 1 || ($dados['action'] ?? null) !== 'delete-store'
            || ($excluida !== null && (! is_int($excluida) || $excluida < 1))) {
            return response()->json(['message' => 'Dados invalidos.'], 422);
        }
        try {
            $operador = PlatformInput::operator($operador);
        } catch (InvalidArgumentException) {
            return response()->json(['message' => 'Dados invalidos.'], 422);
        }

        return response()->json($delete->handle($cliente, $operador, $excluida), 200, ['Cache-Control' => 'no-store']);
    }
}

<?php

namespace App\Http\Controllers\Platform;

use App\Domain\Stores\Actions\ReleaseLoginEmail;
use App\Domain\Stores\Data\PlatformInput;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

/** POST /platform/stores/release-email (D-96, PLATFORM_API.md 3.1.2), ja autenticado por VerifyPlatformSignature. */
final class ReleaseLoginEmailController extends Controller
{
    public function __invoke(Request $request, ReleaseLoginEmail $release): JsonResponse
    {
        $dados = json_decode($request->getContent(), true, 4);
        $dados = is_array($dados) ? $dados : [];
        $texto = fn (string $campo): string => is_string($dados[$campo] ?? null) ? $dados[$campo] : '';
        $cliente = $dados['clientId'] ?? null;
        $email = mb_strtolower(trim($texto('email')));
        try {
            $operador = PlatformInput::operator($texto('operator'));
        } catch (InvalidArgumentException) {
            $operador = null;
        }
        if ($texto('action') !== 'release-email' || ! is_int($cliente) || $cliente < 1 || $operador === null
            || strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return response()->json(['message' => 'Dados invalidos.'], 422);
        }

        return $release->handle($cliente, $email, $operador)
            ? response()->json(['released' => true], 200, ['Cache-Control' => 'no-store'])
            : response()->json(['message' => 'Loja nao encontrada.'], 404);
    }
}

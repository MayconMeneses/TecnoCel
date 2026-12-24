<?php

namespace App\Http\Controllers\Billing;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\Licensing\BillingStatus;
use App\Domain\Licensing\Gateways\MasterApiGateway;
use App\Domain\SupportMode\SupportLinkLookup;
use App\Support\Tenancy\SetStoreContext;
use App\Support\Tenancy\StoreContext;
use App\Support\Tenancy\StoreStatusGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * Botao "Pagar no Mercado Pago" (D-86): pede ao Master o link do pagamento (billing.changePlan, com o plano do resumo,
 * o e-mail do administrador e a volta para /mensalidade) e manda o navegador para ele. A rota fica fora da transacao
 * da loja (chamada HTTP nunca dentro dela): usuario, permissao, MFA e troca de senha sao conferidos aqui, num contexto
 * curto, antes da chamada. So segue para endereco https do Mercado Pago.
 *
 * A ida e por uma pagina curta, e nao por redirecionamento: a CSP (form-action 'self') vale tambem para o destino do
 * redirecionamento de um formulario, e o navegador barrava a saida sem avisar.
 */
final class BillingCheckoutController
{
    private const FALHA = 'Não foi possível abrir o pagamento agora. Tente de novo em alguns minutos.';

    public function __invoke(Request $request, StoreContext $contexto, StoreStatusGuard $lojas, BillingStatus $cobranca,
        SupportLinkLookup $ligacoes, MasterApiGateway $master): RedirectResponse|Response
    {
        $loja = $request->session()->get(SetStoreContext::SESSION_KEY);
        if (! is_int($loja) || $loja < 1 || ! $lojas->isActive($loja)) {
            return redirect()->route('login');
        }
        $email = $contexto->run($loja, function () use ($request): ?string {
            $user = $request->user();
            if (! $user instanceof User) {
                return null;
            }
            abort_if($user->password_must_change || ($user->requiresMfa() && ! $user->hasConfirmedTwoFactor()), 403);
            Gate::forUser($user)->authorize(Permission::BillingView->value);

            return $user->email;
        });
        if ($email === null) {
            return redirect()->route('login');
        }
        $resumo = $cobranca->summary($loja);
        if ($resumo !== null && BillingController::semCobranca($resumo->billing_amount)) {
            return redirect()->route('mensalidade')->with('status', 'Esta loja está sem cobrança: não há nada para pagar.');
        }
        $plano = $resumo->billing_plan_key ?? null;
        $chave = $ligacoes->key($loja);
        if (! is_string($plano) || $chave === null) {
            return redirect()->route('mensalidade')->with('erro', self::FALHA);
        }
        $resposta = $master->mutation($chave, 'billing.changePlan', [
            'planKey' => $plano, 'payerEmail' => $email, 'backUrl' => rtrim((string) config('app.url'), '/').'/mensalidade',
        ]);
        $link = $resposta->ok() ? ($resposta->data['checkoutUrl'] ?? null) : null;
        if (is_string($link) && self::doMercadoPago($link)) {
            return response()->view('billing.abrindo', ['link' => $link])->header('Cache-Control', 'no-store, private');
        }
        if ($resposta->ok() && ($resposta->data['applied'] ?? null) === true) {
            return redirect()->route('mensalidade')->with('status', 'A mensalidade já está em dia: não há nada para pagar agora.');
        }

        return redirect()->route('mensalidade')->with('erro', self::FALHA);
    }

    private static function doMercadoPago(string $link): bool
    {
        $partes = parse_url($link);

        return is_array($partes) && ($partes['scheme'] ?? '') === 'https' && ! isset($partes['user']) && ! isset($partes['port'])
            && preg_match('/(^|\.)mercadopago\.com(\.br)?$/', strtolower((string) ($partes['host'] ?? ''))) === 1;
    }
}

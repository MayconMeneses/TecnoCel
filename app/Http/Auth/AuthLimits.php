<?php

namespace App\Http\Auth;

use App\Domain\Audit\Enums\SecurityEventSeverity;
use App\Domain\Audit\Enums\SecurityEventType;
use App\Domain\Identity\Actions\RecordAuthEvent;
use App\Support\Security\Fingerprint;
use App\Support\Security\SecurityLog;
use App\Support\Tenancy\SetStoreContext;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Throwable;

/**
 * Limites de tentativa do login e do TOTP (SEC-022): 5 por minuto por usuario e 20 por minuto por IP. Excedido:
 * 429 e evento login_throttled. A chave usa impressao digital, nunca o e-mail em claro.
 */
final class AuthLimits
{
    private const POR_USUARIO = 5;

    private const POR_IP = 20;

    /** @return list<Limit> */
    public static function login(Request $request): array
    {
        $usuario = Fingerprint::of((string) $request->input('email'));

        return self::limites('login', 'user:'.$usuario, $request, $usuario);
    }

    /** @return list<Limit> */
    public static function twoFactor(Request $request): array
    {
        $pendente = $request->session()->get('login.id');
        $chave = is_scalar($pendente) ? Fingerprint::of((string) $pendente) : Fingerprint::of($request->session()->getId());

        return self::limites('mfa', 'user:'.$chave, $request, $chave);
    }

    /** @return list<Limit> */
    private static function limites(string $escopo, string $chaveUsuario, Request $request, string $hash): array
    {
        $resposta = fn (Request $r, array $headers): Response => self::excedeu($escopo, $hash, $r, $headers);

        return [
            Limit::perMinute(self::POR_USUARIO)->by($escopo.':'.$chaveUsuario)->response($resposta),
            Limit::perMinute(self::POR_IP)->by($escopo.':ip:'.$request->ip())->response($resposta),
        ];
    }

    /** @param  array<string, string>  $headers */
    private static function excedeu(string $escopo, string $hash, Request $request, array $headers): Response
    {
        $loja = $request->hasSession() ? $request->session()->get(SetStoreContext::SESSION_KEY) : null;
        try {
            app(RecordAuthEvent::class)->handle(
                SecurityEventType::LoginThrottled,
                is_int($loja) ? $loja : null,
                null,
                ['scope' => $escopo, 'subject_hash' => $hash],
                SecurityEventSeverity::Warning,
            );
        } catch (Throwable) {
            SecurityLog::write(SecurityEventSeverity::Warning, SecurityEventType::LoginThrottled->value, ['scope' => $escopo]);
        }

        return response('Muitas tentativas. Aguarde um minuto e tente de novo.', 429, $headers);
    }
}

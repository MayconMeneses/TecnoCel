<?php

namespace App\Domain\WhatsApp\Gateways;

use App\Domain\WhatsApp\Enums\FailureKind;

/** Tabela de erros da Cloud API (docs/WHATSAPP_INTEGRATION.md secao 10). A logica parte do codigo, nao do HTTP. */
final class ErrorClassifier
{
    public static function classify(?int $httpStatus, ?int $code): FailureKind
    {
        if ($code !== null) {
            $conhecido = self::byCode($code);
            if ($conhecido instanceof FailureKind) {
                return $conhecido;
            }
        }
        if ($httpStatus !== null && ($httpStatus >= 500 || in_array($httpStatus, [408, 429], true))) {
            return FailureKind::Transient;
        }
        if ($code !== null) {
            return FailureKind::Unknown;
        }
        if (in_array($httpStatus, [401, 403], true)) {
            return FailureKind::AccountReconnect;
        }

        return FailureKind::Definitive;
    }

    private static function byCode(int $code): ?FailureKind
    {
        return match (true) {
            in_array($code, [0, 190], true) => FailureKind::AccountReconnect,
            in_array($code, [3, 10, 131042, 368, 131031, 130497], true), $code >= 200 && $code <= 299 => FailureKind::AccountPause,
            in_array($code, [130429, 80007, 131016, 131000], true) => FailureKind::Transient,
            in_array($code, [131049, 131056], true) => FailureKind::Deferred,
            in_array($code, [131047, 131026, 131048, 131008, 131009, 135000, 132000, 132001, 132012, 132015, 132016, 132007], true) => FailureKind::Definitive,
            default => null,
        };
    }
}

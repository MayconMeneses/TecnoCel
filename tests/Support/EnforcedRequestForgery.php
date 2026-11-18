<?php

namespace Tests\Support;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;

/**
 * O middleware de CSRF do Laravel se desliga quando APP_ENV=testing (runningUnitTests). Os testes de CSRF trocam o
 * middleware por esta subclasse, que confere o token sempre, para provar a protecao sem depender do ambiente (T-13).
 */
final class EnforcedRequestForgery extends PreventRequestForgery
{
    protected function runningUnitTests(): bool
    {
        return false;
    }
}

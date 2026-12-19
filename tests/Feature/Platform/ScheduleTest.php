<?php

use Illuminate\Console\Scheduling\Schedule;

// Auditoria de 2026-12-10 (item 13): a trava de uma tarefa interrompida vence sozinha muito antes das 24 h padrao.
it('toda tarefa agendada tem trava com prazo curto', function () {
    $prazos = collect(app(Schedule::class)->events())
        ->mapWithKeys(fn ($e): array => [preg_replace('/^.*artisan.? /', '', (string) $e->command) => [$e->withoutOverlapping, $e->expiresAt]])->all();

    expect($prazos)->toBe([
        'whatsapp:dispatch-due' => [true, 10],
        'security:scan-alerts' => [true, 15],
        'retention:purge' => [true, 180],
        'expenses:post-recurring' => [true, 60],
        // Fase 3 (T-20): licenca das lojas ligadas ao Master, a cada 5 minutos.
        'platform:license-sync' => [true, 15],
    ]);
});

<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// withoutOverlapping(minutos): se o agendador cair no meio, a trava vence nesse prazo (o padrao seria 24 h). O prazo
// fica acima do tempo que cada tarefa leva, para duas rodadas nunca correrem juntas.
// Lote 4.4 (REQ-039): pos-venda do WhatsApp; o estado fica no banco e sobrevive a reinicio do agendador.
Schedule::command('whatsapp:dispatch-due')->everyMinute()->withoutOverlapping(10);

// Lote 6.3 (SEC-027): alertas de seguranca por loja (config/security_alerts.php).
Schedule::command('security:scan-alerts')->everyFiveMinutes()->withoutOverlapping(15);

// D-46: eliminacao automatica dos dados vencidos (politica da D-44), uma vez por dia, de madrugada.
Schedule::command('retention:purge')->dailyAt('03:30')->withoutOverlapping(180);
// D-51: despesas fixas do mes no dia do vencimento, uma vez por dia (rodar de novo nao duplica: um lancamento por mes no banco).
Schedule::command('expenses:post-recurring')->dailyAt('06:00')->withoutOverlapping(60);
// D-84 (fase 3): licenca de cada loja ligada ao Master; cada consulta tem 5 s de limite.
Schedule::command('platform:license-sync')->everyFiveMinutes()->withoutOverlapping(15);

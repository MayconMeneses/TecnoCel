<?php

// Alertas de seguranca (lote 6.3, SEC-027, SECURITY_BASELINE secao 8; limites em T-15). Cada regra conta eventos de
// security_events da loja numa janela deslizante; ao atingir o limite grava UM evento security_alert_raised por
// regra e por alvo dentro da janela, que tambem vai para o canal de log "security". Eventos sem loja (login de
// e-mail desconhecido, webhook com assinatura invalida) nao sao visiveis por loja e ficam fora (BACKUP_RECOVERY e
// DEPLOYMENT tratam do monitor externo, que depende da hospedagem). Estorno ou ajuste alto: RaiseMoneyAlerts (D-32).
return [
    'window_minutes' => (int) env('SECURITY_ALERT_WINDOW_MINUTES', 15),

    // Estorno ou ajuste a partir deste valor, em centavos, alerta (D-32, resolve G-29): R$ 500,00 por padrao; 0 desliga.
    'money_limit_cents' => (int) env('SECURITY_ALERT_MONEY_LIMIT_CENTS', 50000),

    'rules' => [
        // per: "loja" conta todos os eventos da loja; "usuario" conta por usuario (user_id do evento).
        'login_failures' => ['types' => ['login_failed'], 'per' => 'loja', 'threshold' => 10, 'severity' => 'critical'],
        'mfa_failures' => ['types' => ['mfa_failed'], 'per' => 'usuario', 'threshold' => 5, 'severity' => 'critical'],
        'login_throttled' => ['types' => ['login_throttled'], 'per' => 'loja', 'threshold' => 3, 'severity' => 'warning'],
        'mass_download' => ['types' => ['attachment_downloaded'], 'per' => 'usuario', 'threshold' => 50, 'severity' => 'warning'],
        'mass_export' => ['types' => ['export_generated'], 'per' => 'usuario', 'threshold' => 10, 'severity' => 'warning'],
        'privilege_change' => [
            'types' => ['role_granted', 'role_revoked', 'user_mfa_reset', 'user_mfa_reset_by_operator', 'user_password_reset'],
            'per' => 'loja', 'threshold' => 1, 'severity' => 'warning',
        ],
    ],
];

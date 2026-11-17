<?php

// WhatsApp Business Platform (Cloud API). Desenho em docs/WHATSAPP_INTEGRATION.md; decisao D-09.
// Envio real DESLIGADO por padrao: o gateway so e o da Meta se o AMBIENTE habilitar (driver=cloud E
// cloud_enabled=true) E a LOJA estiver habilitada (whatsapp_accounts.real_sending_enabled). Caso contrario o
// gateway e o FakeGateway, que nunca sai para a rede e e recusado em producao.
return [
    // fake | cloud
    'driver' => env('WHATSAPP_DRIVER', 'fake'),

    // Segunda chave do ambiente: sem ela, driver=cloud nao liga o envio real.
    'cloud_enabled' => (bool) env('WHATSAPP_CLOUD_ENABLED', false),

    'graph_url' => env('WHATSAPP_GRAPH_URL', 'https://graph.facebook.com'),

    // A versao da Graph API deve ser conferida na Meta antes de habilitar o envio real (docs/WHATSAPP_INTEGRATION.md).
    'graph_version' => env('WHATSAPP_GRAPH_VERSION', 'v23.0'),

    'timeout_seconds' => (int) env('WHATSAPP_TIMEOUT_SECONDS', 10),
    'connect_timeout_seconds' => (int) env('WHATSAPP_CONNECT_TIMEOUT_SECONDS', 5),

    // Webhook (lote 4.3): segredos so do ambiente. Vazio ou CHANGE_ME_* = nao configurado (o webhook falha fechado).
    'webhook' => [
        'app_secret' => env('WHATSAPP_APP_SECRET'),
        'verify_token' => env('WHATSAPP_VERIFY_TOKEN'),
        'rate_per_minute' => (int) env('WHATSAPP_WEBHOOK_RATE_PER_MINUTE', 300),
        'max_body_bytes' => (int) env('WHATSAPP_WEBHOOK_MAX_BODY_BYTES', 1048576),
    ],
];

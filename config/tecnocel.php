<?php

// Configuracao central do produto (D-12). O nome da loja NAO fica aqui: e dado cadastrado em stores/store_settings.
return [
    'name' => env('APP_NAME', 'Tecnocel'),

    // Versao publicada (D-24, D-25): gerada na implantacao (APP_VERSION ou tag de release); nunca vem do usuario.
    'version' => env('APP_VERSION', 'dev'),
    // Commit publicado (rota /version para o Master); so hexadecimal, gerado na implantacao.
    'commit' => env('APP_COMMIT', ''),

    // Texto alternativo da logomarca da barra (D-36); o arquivo fica em public/brand/logo.{svg,png,webp}.
    'logo_alt' => 'MM System Creator',

    // Tela "Logo da sua loja" no primeiro acesso (D-87): vale para toda loja, menos as desta lista (ids separados por
    // virgula). Na lista fica so a loja de apresentacao do dono, que divide o sistema com os clientes (D-91).
    'logo_prompt_skip_stores' => array_values(array_filter(array_map(intval(...), explode(',', (string) env('TECNOCEL_LOGO_PROMPT_SKIP_STORES', ''))))),

    // Limite do endpoint de versao por IP e por minuto (D-24; 300 desde D-33, resolve G-30: lojas com varios
    // computadores atras do mesmo IP). O ambiente de teste de navegador, com todo o trafego de um IP so, usa 600.
    'version_rate_per_minute' => (int) env('TECNOCEL_VERSION_RATE_PER_MINUTE', 300),

    // Cadastro de lojas pelo Master (fase 3, PLATFORM_API.md 3.1). Segredo com 32 caracteres ou mais; vazio ou
    // CHANGE_ME_* conta como nao configurado e a rota recusa tudo.
    'provision' => [
        'secret' => (string) env('TECNOCEL_PROVISION_SECRET', ''),
        'tolerance_seconds' => 60,
        'nonce_ttl_seconds' => 600,
        'rate_per_minute' => 10,
    ],

    // Licenca vinda do Master (D-84, PLATFORM_API.md 2): sync.mySnapshot a cada 5 min por loja, 5 s de limite, sem
    // seguir redirecionamento e fora de transacao. URL so https (http so com allow_http, para testes locais).
    'master' => [
        'url' => (string) env('SAAS_CORE_URL', ''),
        'timeout_seconds' => 5,
        // Abrir o pagamento espera o Master falar com o Mercado Pago (cancela a autorizacao antiga e cria a nova): medido
        // 5,3 s com a conta de teste. Desistir antes deixaria a autorizacao criada e a loja vendo um erro.
        'checkout_timeout_seconds' => 20,
        'allow_http' => (bool) env('SAAS_CORE_ALLOW_HTTP', false),
        'refresh_rate_per_minute' => 5,
    ],
];

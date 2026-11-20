<?php

// Configuracao central do produto (D-12). O nome da loja NAO fica aqui: e dado cadastrado em stores/store_settings.
return [
    'name' => env('APP_NAME', 'Tecnocel'),

    // Versao publicada (D-24, D-25): gerada na implantacao (APP_VERSION ou tag de release); nunca vem do usuario.
    'version' => env('APP_VERSION', 'dev'),

    // Texto alternativo da logomarca da barra (D-36); o arquivo fica em public/brand/logo.{svg,png,webp}.
    'logo_alt' => 'MM System Creator',

    // Limite do endpoint de versao por IP e por minuto (D-24; 300 desde D-33, resolve G-30: lojas com varios
    // computadores atras do mesmo IP). O ambiente de teste de navegador, com todo o trafego de um IP so, usa 600.
    'version_rate_per_minute' => (int) env('TECNOCEL_VERSION_RATE_PER_MINUTE', 300),
];

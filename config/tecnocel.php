<?php

// Configuracao central do produto (D-12). O nome da loja NAO fica aqui: e dado cadastrado em stores/store_settings.
return [
    'name' => env('APP_NAME', 'Tecnocel'),

    // Versao publicada (D-24, D-25): gerada na implantacao (APP_VERSION ou tag de release); nunca vem do usuario.
    'version' => env('APP_VERSION', 'dev'),
];

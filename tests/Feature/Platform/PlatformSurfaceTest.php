<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

// D-13 / D-23: plataforma so por artisan; D-07: comandos nao leem dado de cliente.
it('os quatro comandos de plataforma estao registrados', function () {
    expect(array_keys(Artisan::all()))->toContain('platform:store-create', 'platform:store-suspend', 'platform:store-reactivate', 'platform:store-list');
});

it('nenhuma rota HTTP expoe a plataforma (nada de platform, admin de lojas nem acao de Stores/Console)', function () {
    foreach (Route::getRoutes()->getRoutes() as $rota) {
        $acao = $rota->getActionName();
        expect($rota->uri())->not->toMatch('/platform|store-(create|suspend|reactivate|list)/i')
            ->and($acao)->not->toContain('App\\Domain\\Stores')->not->toContain('App\\Console');
    }
});

it('NoCustomerDataTest: o codigo de plataforma so toca as tabelas stores e security_events', function () {
    $raiz = dirname(__DIR__, 3);
    $pastas = ['app/Domain/Stores', 'app/Domain/Audit', 'app/Console/Commands/Platform', 'app/Support/Security'];
    $proibidas = '/\b(customers?|service_orders?|users?|user_roles|payments?|financial_adjustments|warrant(y|ies)\w*|whatsapp_\w+|communication_consents|customer_follow_ups)\b/i';
    $achados = [];
    foreach ($pastas as $pasta) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($raiz.'/'.$pasta, FilesystemIterator::SKIP_DOTS)) as $arq) {
            if ($arq->getExtension() !== 'php') {
                continue;
            }
            $codigo = (string) file_get_contents($arq->getPathname());
            preg_match_all("/->table\('([a-z_]+)'\)|::on\([^)]*\)/", $codigo, $m);
            foreach ($m[1] as $tabela) {
                if ($tabela !== '' && ! in_array($tabela, ['stores', 'security_events'], true)) {
                    $achados[] = $arq->getFilename().':'.$tabela;
                }
            }
            // Retira comentarios e nomes de classe de dominio antes de procurar nomes de tabelas de cliente.
            $semComentarios = preg_replace('#/\*.*?\*/|//[^\n]*#s', '', $codigo);
            if (preg_match($proibidas, (string) $semComentarios) === 1) {
                $achados[] = $arq->getFilename().':cliente';
            }
        }
    }

    expect($achados)->toBe([]);
});

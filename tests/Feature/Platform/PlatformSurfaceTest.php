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

/**
 * Excecao explicita e restrita (D-26): so este arquivo pode citar "user" (o comando age sobre um usuario).
 * Nele continuam proibidos tabelas de cliente/OS, DB, Model, query builder e qualquer colaborador alem de
 * ResetUserMfaByOperator (e as classes de validacao de entrada).
 */
const EXCECAO_D26 = 'app/Console/Commands/Platform/UserResetMfa.php';

/** @return list<string> achados de um arquivo de codigo de plataforma; $relativo e o caminho relativo a raiz. */
function achadosNoCustomerData(string $relativo, string $codigo): array
{
    $tudo = '/\b(customers?|service_orders?|users?|user_roles|payments?|financial_adjustments|warrant(y|ies)\w*|whatsapp_\w+|communication_consents|customer_follow_ups)\b/i';
    $semUser = '/\b(customers?|service_orders?|user_roles|payments?|financial_adjustments|warrant(y|ies)\w*|whatsapp_\w+|communication_consents|customer_follow_ups)\b/i';
    $nome = basename($relativo);
    $achados = [];
    preg_match_all("/->table\('([a-z_]+)'\)|::on\([^)]*\)/", $codigo, $m);
    foreach ($m[1] as $tabela) {
        if ($tabela !== '' && ! in_array($tabela, ['stores', 'security_events'], true)) {
            $achados[] = $nome.':'.$tabela;
        }
    }
    // Retira comentarios e nomes de classe de dominio antes de procurar nomes de tabelas de cliente.
    $semComentarios = (string) preg_replace('#/\*.*?\*/|//[^\n]*#s', '', $codigo);
    $excecao = $relativo === EXCECAO_D26;
    if (preg_match($excecao ? $semUser : $tudo, $semComentarios) === 1) {
        $achados[] = $nome.':cliente';
    }
    if ($excecao) {
        if (preg_match('/\bDB::|->table\(|::query\(|\bnew\s+User\b|PlatformConnection|Models\\|withoutGlobalScopes|->(select|statement|unprepared)\(/', $semComentarios) === 1) {
            $achados[] = $nome.':acesso-direto';
        }
        preg_match_all('/^use (App\\\\[^;]+);/m', $codigo, $usos);
        $permitidos = ['App\Domain\Identity\Actions\ResetUserMfaByOperator', 'App\Domain\Identity\Data\AdminInput', 'App\Domain\Stores\Data\PlatformInput'];
        foreach (array_diff($usos[1], $permitidos) as $uso) {
            $achados[] = $nome.':uso:'.$uso;
        }
    }

    return $achados;
}

it('NoCustomerDataTest: o codigo de plataforma so toca as tabelas stores e security_events', function () {
    $raiz = dirname(__DIR__, 3);
    $pastas = ['app/Domain/Stores', 'app/Domain/Audit', 'app/Console/Commands/Platform', 'app/Support/Security'];
    $achados = [];
    foreach ($pastas as $pasta) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($raiz.'/'.$pasta, FilesystemIterator::SKIP_DOTS)) as $arq) {
            if ($arq->getExtension() !== 'php') {
                continue;
            }
            $relativo = str_replace('\\', '/', substr($arq->getPathname(), strlen($raiz) + 1));
            $achados = array_merge($achados, achadosNoCustomerData($relativo, (string) file_get_contents($arq->getPathname())));
        }
    }

    expect($achados)->toBe([]);
});

it('NoCustomerDataTest: a excecao do D-26 vale so para UserResetMfa.php e continua barrando acesso a dados', function () {
    $codigo = (string) file_get_contents(dirname(__DIR__, 3).'/'.EXCECAO_D26);
    $outro = 'app/Console/Commands/Platform/OutroComando.php';

    expect(achadosNoCustomerData(EXCECAO_D26, $codigo))->toBe([])
        // o mesmo codigo em qualquer outro arquivo da pasta continua reprovado
        ->and(achadosNoCustomerData($outro, $codigo))->toBe(['OutroComando.php:cliente'])
        // no arquivo da excecao, tabelas de cliente/OS, DB, Model e colaboradores extras sao reprovados
        ->and(achadosNoCustomerData(EXCECAO_D26, $codigo."\n\$x = 'customers';"))->toBe(['UserResetMfa.php:cliente'])
        ->and(achadosNoCustomerData(EXCECAO_D26, $codigo."\n\$x = 'service_orders';"))->toBe(['UserResetMfa.php:cliente'])
        ->and(achadosNoCustomerData(EXCECAO_D26, $codigo."\nDB::table('customers')->get();"))->toContain('UserResetMfa.php:cliente', 'UserResetMfa.php:acesso-direto')
        ->and(achadosNoCustomerData(EXCECAO_D26, $codigo."\n\$u = new User;"))->toBe(['UserResetMfa.php:acesso-direto'])
        ->and(achadosNoCustomerData(EXCECAO_D26, "use App\\Domain\\Identity\\Models\\User;\n".$codigo))->toContain('UserResetMfa.php:uso:App\Domain\Identity\Models\User');
});

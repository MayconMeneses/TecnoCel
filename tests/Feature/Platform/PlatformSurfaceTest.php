<?php

use App\Http\Controllers\Platform\DeleteStoreController;
use App\Http\Controllers\Platform\ProvisionStoreController;
use App\Http\Controllers\Platform\ReleaseLoginEmailController;
use App\Http\Middleware\VerifyPlatformSignature;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

// D-13 / D-23: plataforma por artisan; D-07: comandos nao leem dado de cliente. A D-79 (fase 3, T-20) abriu a
// porta HTTP do cadastro assinado pelo Master e a D-95 a da exclusao; o resto continua so por artisan.
it('os quatro comandos de plataforma estao registrados', function () {
    expect(array_keys(Artisan::all()))->toContain('platform:store-create', 'platform:store-suspend', 'platform:store-reactivate', 'platform:store-list');
});

it('so cadastro (D-79), exclusao (D-95) e liberacao de e-mail (D-96), assinados, expoem a plataforma por HTTP; nada de admin de lojas nem acao de Stores/Console', function () {
    $plataforma = [];
    foreach (Route::getRoutes()->getRoutes() as $rota) {
        $acao = $rota->getActionName();
        expect($rota->uri())->not->toMatch('/store-(create|suspend|reactivate|list)/i')
            ->and($acao)->not->toContain('App\\Domain\\Stores')->not->toContain('App\\Console');
        if (preg_match('/platform/i', $rota->uri()) === 1) {
            $plataforma[implode('|', array_diff($rota->methods(), ['HEAD'])).' '.$rota->uri()] = explode('@', $acao)[0];
            expect($rota->gatherMiddleware())->toContain(VerifyPlatformSignature::class)->not->toContain('web');
        }
    }

    expect($plataforma)->toBe(['POST platform/stores' => ProvisionStoreController::class, 'POST platform/stores/delete' => DeleteStoreController::class,
        'POST platform/stores/release-email' => ReleaseLoginEmailController::class]);
});

/**
 * Excecao explicita e restrita (D-26): so este arquivo pode citar "user" (o comando age sobre um usuario).
 * Nele continuam proibidos tabelas de cliente/OS, DB, Model, query builder e qualquer colaborador alem de
 * ResetUserMfaByOperator (e as classes de validacao de entrada).
 */
const EXCECAO_D26 = 'app/Console/Commands/Platform/UserResetMfa.php';

/**
 * Excecao explicita e restrita (D-79, T-20): o cadastro pelo Master cria o primeiro administrador e a ligacao com o
 * Master. So este arquivo pode tocar users, user_roles e platform_store_links; tabelas de cliente, OS e dinheiro
 * continuam proibidas (o papel tecnocel_platform tambem nao as le, ver tests/Security/PlatformRoleTest.php).
 */
const EXCECAO_D79 = 'app/Domain/Stores/Actions/ProvisionStore.php';

/** Tabelas de plataforma que nao sao de cliente (T-20); o codigo de licenca e do nonce so toca estas e stores. */
const TABELAS_DE_PLATAFORMA = ['stores', 'security_events', 'platform_store_links', 'store_licenses', 'platform_request_nonces',
    // D-96: liberacao de e-mail de login gravada pelo Master; o tecnocel_app nem a le.
    'login_email_releases'];

/** @return list<string> achados de um arquivo de codigo de plataforma; $relativo e o caminho relativo a raiz. */
function achadosNoCustomerData(string $relativo, string $codigo): array
{
    $tudo = '/\b(customers?|service_orders?|users?|user_roles|payments?|financial_adjustments|warrant(y|ies)\w*|whatsapp_\w+|communication_consents|customer_follow_ups)\b/i';
    $semUser = '/\b(customers?|service_orders?|user_roles|payments?|financial_adjustments|warrant(y|ies)\w*|whatsapp_\w+|communication_consents|customer_follow_ups)\b/i';
    $nome = basename($relativo);
    $achados = [];
    $semContas = '/\b(customers?|service_orders?|payments?|financial_adjustments|warrant(y|ies)\w*|whatsapp_\w+|communication_consents|customer_follow_ups)\b/i';
    $d79 = $relativo === EXCECAO_D79;
    $permitidas = $d79 ? [...TABELAS_DE_PLATAFORMA, 'users', 'user_roles'] : TABELAS_DE_PLATAFORMA;
    preg_match_all("/->table\('([a-z_]+)'\)|::on\([^)]*\)/", $codigo, $m);
    foreach ($m[1] as $tabela) {
        if ($tabela !== '' && ! in_array($tabela, $permitidas, true)) {
            $achados[] = $nome.':'.$tabela;
        }
    }
    // Retira comentarios e nomes de classe de dominio antes de procurar nomes de tabelas de cliente.
    $semComentarios = (string) preg_replace('#/\*.*?\*/|//[^\n]*#s', '', $codigo);
    $excecao = $relativo === EXCECAO_D26;
    if (preg_match($d79 ? $semContas : ($excecao ? $semUser : $tudo), $semComentarios) === 1) {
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

it('NoCustomerDataTest: o codigo de plataforma so toca stores, security_events e as tabelas de ligacao com o Master', function () {
    $raiz = dirname(__DIR__, 3);
    $pastas = ['app/Domain/Stores', 'app/Domain/Audit', 'app/Domain/Licensing', 'app/Console/Commands/Platform', 'app/Support/Security',
        'app/Http/Controllers/Platform', 'app/Http/Middleware/VerifyPlatformSignature.php'];
    $achados = [];
    foreach ($pastas as $pasta) {
        $arquivos = is_file($raiz.'/'.$pasta) ? [new SplFileInfo($raiz.'/'.$pasta)]
            : new RecursiveIteratorIterator(new RecursiveDirectoryIterator($raiz.'/'.$pasta, FilesystemIterator::SKIP_DOTS));
        foreach ($arquivos as $arq) {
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

it('NoCustomerDataTest: a excecao da D-79 vale so para ProvisionStore.php e continua barrando dados de cliente', function () {
    $codigo = (string) file_get_contents(dirname(__DIR__, 3).'/'.EXCECAO_D79);
    $outro = 'app/Domain/Stores/Actions/OutraAcao.php';

    expect(achadosNoCustomerData(EXCECAO_D79, $codigo))->toBe([])
        // o mesmo codigo em qualquer outro arquivo de plataforma continua reprovado
        ->and(achadosNoCustomerData($outro, $codigo))->toContain('OutraAcao.php:users', 'OutraAcao.php:user_roles', 'OutraAcao.php:cliente')
        // no arquivo da excecao, tabelas de cliente, OS e dinheiro sao reprovadas
        ->and(achadosNoCustomerData(EXCECAO_D79, $codigo."\n\$c->table('customers')->get();"))->toContain('ProvisionStore.php:customers', 'ProvisionStore.php:cliente')
        ->and(achadosNoCustomerData(EXCECAO_D79, $codigo."\n\$x = 'service_orders';"))->toBe(['ProvisionStore.php:cliente'])
        ->and(achadosNoCustomerData(EXCECAO_D79, $codigo."\n\$c->table('payments')->get();"))->toContain('ProvisionStore.php:payments', 'ProvisionStore.php:cliente');
});

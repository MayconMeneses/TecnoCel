<?php

use App\Domain\Stores\ProvisionConnection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Tests\Support\AuthFixture as A;
use Tests\Support\PlatformFixture as P;
use Tests\Support\RlsFixture as F;

// Fase 3 (PLATFORM_API.md 3.1 e 5, T-20): cadastro assinado de loja pelo Master. Banco real, papel tecnocel_platform.
const SEGREDO_CADASTRO = 'segredo-de-teste-do-cadastro-com-mais-de-32';

beforeEach(function () {
    A::isolarCache();
    config(['tecnocel.provision.secret' => SEGREDO_CADASTRO]);
});

/**
 * @param  array<string, mixed>  $troca
 * @return array<string, mixed>
 */
function pedidoCadastro(array $troca = []): array
{
    return array_merge([
        'clientId' => random_int(1_000_000, 900_000_000), 'storeName' => P::nomeUnico('Loja Master'),
        'adminName' => 'Dona da Loja', 'adminEmail' => 'adm'.bin2hex(random_bytes(5)).'@teste.local',
        'apiKey' => 'rk_live_'.bin2hex(random_bytes(32)), 'operator' => 'master.7',
    ], $troca);
}

/**
 * @param  array<string, mixed>  $corpo
 * @param  array<string, string>  $troca  cabecalhos a substituir
 * @return TestResponse<Response>
 */
function cadastrar(array $corpo, array $troca = [], ?string $segredo = null): TestResponse
{
    $cru = json_encode($corpo, JSON_THROW_ON_ERROR);
    $data = (string) time();
    $nonce = bin2hex(random_bytes(16));
    $h = ['X-Tecnocel-Timestamp' => $data, 'X-Tecnocel-Nonce' => $nonce,
        'X-Tecnocel-Signature' => hash_hmac('sha256', $data."\n".$nonce."\n".$cru, $segredo ?? SEGREDO_CADASTRO)];
    $h = array_merge($h, $troca);
    if (isset($troca['X-Tecnocel-Timestamp']) && ! isset($troca['X-Tecnocel-Signature'])) {
        $h['X-Tecnocel-Signature'] = hash_hmac('sha256', $h['X-Tecnocel-Timestamp']."\n".$h['X-Tecnocel-Nonce']."\n".$cru, SEGREDO_CADASTRO);
    }
    $server = ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'];
    foreach ($h as $k => $v) {
        $server['HTTP_'.strtoupper(str_replace('-', '_', $k))] = $v;
    }

    return test()->call('POST', '/platform/stores', [], [], [], $server, $cru);
}

function ligacaoDo(int $cliente): ?object
{
    return ProvisionConnection::get()->table('platform_store_links')->where('client_id', $cliente)->first();
}

it('201: cria loja, administrador com senha temporaria, papel, ligacao com chave cifrada e evento', function () {
    $pedido = pedidoCadastro();
    $r = cadastrar($pedido)->assertStatus(201);
    expect((string) $r->headers->get('Cache-Control'))->toContain('no-store');
    $loja = (int) $r->json('storeId');
    $senha = (string) $r->json('temporaryPassword');

    expect(strlen($senha))->toBe(16)->and($r->getContent())->not->toContain($pedido['apiKey']);
    $ligacao = ligacaoDo($pedido['clientId']);
    expect((int) $ligacao->store_id)->toBe($loja)
        ->and($ligacao->api_key_encrypted)->not->toContain('rk_live_')
        ->and(Crypt::decryptString($ligacao->api_key_encrypted))->toBe($pedido['apiKey']);
    F::em($loja, function () use ($pedido, $senha, $ligacao) {
        $u = DB::table('users')->where('email', $pedido['adminEmail'])->first();
        expect(Hash::check($senha, $u->password))->toBeTrue()->and($u->password_must_change)->toBeTrue()
            ->and((int) $ligacao->admin_user_id)->toBe((int) $u->id)
            ->and(DB::table('user_roles')->where('user_id', $u->id)->value('role'))->toBe('administrator');
    });
    $eventos = array_filter(P::eventosDaLoja($loja), fn ($e) => $e->type === 'store_provisioned');
    expect($eventos)->toHaveCount(1)->and(json_decode(array_values($eventos)[0]->context, true))
        ->toMatchArray(['operator' => 'master.7', 'client_id' => $pedido['clientId']]);
});

it('reenvio do mesmo cliente nao duplica: troca a chave e gera senha nova so se o administrador nunca entrou', function () {
    $pedido = pedidoCadastro();
    $loja = (int) cadastrar($pedido)->assertStatus(201)->json('storeId');
    $novaChave = 'rk_live_'.bin2hex(random_bytes(32));

    $r = cadastrar(array_merge($pedido, ['apiKey' => $novaChave]))->assertStatus(200);
    expect((int) $r->json('storeId'))->toBe($loja)->and(strlen((string) $r->json('temporaryPassword')))->toBe(16)
        ->and(Crypt::decryptString(ligacaoDo($pedido['clientId'])->api_key_encrypted))->toBe($novaChave)
        ->and(DB::table('stores')->where('name', $pedido['storeName'])->count())->toBe(1);
    F::em($loja, fn () => expect(Hash::check((string) $r->json('temporaryPassword'),
        (string) DB::table('users')->where('email', $pedido['adminEmail'])->value('password')))->toBeTrue());
});

it('depois do primeiro acesso, o reenvio troca a chave e devolve senha nula', function () {
    $pedido = pedidoCadastro();
    $loja = (int) cadastrar($pedido)->assertStatus(201)->json('storeId');
    F::em($loja, fn () => DB::table('users')->where('email', $pedido['adminEmail'])->update(['last_login_at' => now()->format('Y-m-d H:i:sP')]));
    $hash = F::em($loja, fn () => DB::table('users')->where('email', $pedido['adminEmail'])->value('password'));

    cadastrar($pedido)->assertStatus(200)->assertJson(['storeId' => $loja, 'temporaryPassword' => null]);
    expect(F::em($loja, fn () => DB::table('users')->where('email', $pedido['adminEmail'])->value('password')))->toBe($hash);
});

it('409: nome de loja ou e-mail ja usados por outro cliente, sem criar nada', function () {
    $primeiro = pedidoCadastro();
    cadastrar($primeiro)->assertStatus(201);
    $lojas = DB::table('stores')->count();

    cadastrar(pedidoCadastro(['storeName' => mb_strtoupper($primeiro['storeName'])]))->assertStatus(409)->assertJson(['code' => 'store_name_taken']);
    cadastrar(pedidoCadastro(['adminEmail' => strtoupper($primeiro['adminEmail'])]))->assertStatus(409)->assertJson(['code' => 'email_taken']);
    expect(DB::table('stores')->count())->toBe($lojas);
});

it('422: campos invalidos, sem ecoar valores', function (array $troca, string $campo) {
    $r = cadastrar(pedidoCadastro($troca))->assertStatus(422)->assertJsonValidationErrors($campo);
    expect($r->getContent())->not->toContain('<script');
})->with([
    [['clientId' => '42'], 'clientId'], [['clientId' => 0], 'clientId'], [['storeName' => 'x'], 'storeName'],
    [['adminEmail' => 'nao-e-email'], 'adminEmail'], [['apiKey' => 'rk_live_curta'], 'apiKey'],
    [['operator' => 'fulano@exemplo.com'], 'operator'], [['adminName' => '<script>'], 'adminName'],
]);

it('401 sem corpo: assinatura errada, data vencida, cabecalho malformado e nonce repetido', function () {
    $pedido = pedidoCadastro();
    cadastrar($pedido, [], 'outro-segredo-qualquer-com-mais-de-32-chars')->assertStatus(401)->assertContent('');
    cadastrar($pedido, ['X-Tecnocel-Timestamp' => (string) (time() - 61), 'X-Tecnocel-Nonce' => bin2hex(random_bytes(16))])->assertStatus(401);
    cadastrar($pedido, ['X-Tecnocel-Nonce' => 'ZZ'])->assertStatus(401);

    $nonce = bin2hex(random_bytes(16));
    $data = (string) time();
    $troca = ['X-Tecnocel-Timestamp' => $data, 'X-Tecnocel-Nonce' => $nonce];
    cadastrar($pedido, $troca)->assertStatus(201);
    cadastrar($pedido, $troca)->assertStatus(401);
    expect(DB::table('stores')->where('name', $pedido['storeName'])->count())->toBe(1);
});

it('401 com o segredo ausente ou ainda CHANGE_ME, mesmo com assinatura certa para ele', function (string $segredo) {
    config(['tecnocel.provision.secret' => $segredo]);
    cadastrar(pedidoCadastro(), [], $segredo === '' ? 'x' : $segredo)->assertStatus(401);
})->with(['', 'CHANGE_ME_PROVISION_SECRET_com_mais_de_32_caracteres', 'curto']);

it('o corpo alterado depois de assinado e recusado', function () {
    $pedido = pedidoCadastro();
    $cru = json_encode($pedido, JSON_THROW_ON_ERROR);
    $data = (string) time();
    $nonce = bin2hex(random_bytes(16));
    $assinatura = hash_hmac('sha256', $data."\n".$nonce."\n".$cru, SEGREDO_CADASTRO);
    $outro = json_encode(array_merge($pedido, ['storeName' => 'Trocada '.bin2hex(random_bytes(3))]), JSON_THROW_ON_ERROR);

    test()->call('POST', '/platform/stores', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_TECNOCEL_TIMESTAMP' => $data,
        'HTTP_X_TECNOCEL_NONCE' => $nonce, 'HTTP_X_TECNOCEL_SIGNATURE' => $assinatura], $outro)->assertStatus(401);
});

it('limite de 10 por minuto: a 11a chamada recebe 429', function () {
    for ($i = 0; $i < 10; $i++) {
        cadastrar(['x' => $i], [], 'errado-errado-errado-errado-errado-errado')->assertStatus(401);
    }
    cadastrar(pedidoCadastro())->assertStatus(429);
});

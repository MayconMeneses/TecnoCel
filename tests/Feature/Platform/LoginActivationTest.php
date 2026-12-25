<?php

use App\Domain\Identity\Activation\ActivationLink;
use App\Domain\Stores\ProvisionConnection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Tests\Support\AuthFixture as A;
use Tests\Support\PlatformFixture as P;
use Tests\Support\RlsFixture as F;
use Tests\Support\SupportFixture as SF;

// D-109 (PLATFORM_API.md 3.1.3): o cliente cria a propria senha por um link de uso unico; a hora do login nao muda.
const SEGREDO_ATIVACAO = 'segredo-de-teste-da-ativacao-com-mais-de-32';
const SENHA_NOVA = 'uma senha bem comprida 42';

beforeEach(function () {
    A::isolarCache();
    config(['tecnocel.provision.secret' => SEGREDO_ATIVACAO]);
});

/**
 * @param  array<string, mixed>  $troca
 * @return array<string, mixed>
 */
function pedidoComLink(array $troca = []): array
{
    return array_merge(['clientId' => random_int(1_000_000, 900_000_000), 'storeName' => P::nomeUnico('Loja Link'), 'adminName' => 'Dona da Loja',
        'adminEmail' => 'lnk'.bin2hex(random_bytes(5)).'@teste.local', 'apiKey' => 'rk_live_'.bin2hex(random_bytes(32)), 'operator' => 'master.7', 'activation' => true], $troca);
}

/**
 * @param  array<string, mixed>  $corpo
 * @return TestResponse<Response>
 */
function cadastrarComLink(array $corpo, string $rota = '/platform/stores'): TestResponse
{
    $cru = json_encode($corpo, JSON_THROW_ON_ERROR);
    $data = (string) time();
    $nonce = bin2hex(random_bytes(16));

    return test()->call('POST', $rota, [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_TECNOCEL_TIMESTAMP' => $data, 'HTTP_X_TECNOCEL_NONCE' => $nonce,
        'HTTP_X_TECNOCEL_SIGNATURE' => hash_hmac('sha256', $data."\n".$nonce."\n".$cru, SEGREDO_ATIVACAO)], $cru);
}

/** @return TestResponse<Response> */
function ativar(string $codigo, string $senha = SENHA_NOVA, ?string $repetida = null): TestResponse
{
    return test()->from('/ativar')->post('/ativar', ['token' => $codigo, 'password' => $senha, 'password_confirmation' => $repetida ?? $senha]);
}

function usuarioDoLink(int $loja, string $email): object
{
    return F::em($loja, fn () => DB::table('users')->where('email', $email)->first());
}

it('cadastro com link: sem senha na resposta, codigo guardado so como hash e a hora real do login', function () {
    $antes = now()->getTimestampMs();
    $pedido = pedidoComLink();
    $r = cadastrarComLink($pedido)->assertStatus(201)->assertJson(['temporaryPassword' => null]);
    $codigo = (string) $r->json('activationToken');
    $loja = (int) $r->json('storeId');

    expect($codigo)->toMatch('/^[A-Za-z0-9_-]{43}$/')
        ->and($r->json('accessCreatedAt'))->toBeInt()->toBeGreaterThanOrEqual($antes - 2000)->toBeLessThanOrEqual(now()->getTimestampMs() + 2000);
    $linha = ProvisionConnection::get()->table('login_activations')->where('store_id', $loja)->first();
    expect($linha->token_hash)->toBe(hash('sha256', $codigo))->and($linha->used_at)->toBeNull();
    expect(json_encode(P::eventosDaLoja($loja)))->not->toContain($codigo)->not->toContain($pedido['adminEmail']);
});

it('sem pedir o link nada muda no contrato antigo, e o reenvio devolve a mesma hora do login', function () {
    $pedido = pedidoComLink(['activation' => false]);
    $r = cadastrarComLink($pedido)->assertStatus(201)->assertJson(['activationToken' => null]);
    expect(strlen((string) $r->json('temporaryPassword')))->toBe(16);
    $this->travel(3)->days();
    // O relogio adiantado so vale para o Laravel; a assinatura usa time() e continua certa.
    $this->travelBack();
    cadastrarComLink($pedido)->assertStatus(200)->assertJson(['accessCreatedAt' => $r->json('accessCreatedAt')]);
});

it('a pessoa cria a senha, entra com ela e o link nao serve de novo', function () {
    $pedido = pedidoComLink();
    $r = cadastrarComLink($pedido)->assertStatus(201);
    [$loja, $codigo] = [(int) $r->json('storeId'), (string) $r->json('activationToken')];

    $this->get('/ativar')->assertOk()->assertSee('Criar sua senha')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    expect(ProvisionConnection::get()->table('login_activations')->where('store_id', $loja)->value('used_at'))->toBeNull();

    ativar($codigo)->assertRedirect(route('login'))->assertSessionHas('status');
    $u = usuarioDoLink($loja, $pedido['adminEmail']);
    expect(Hash::check(SENHA_NOVA, $u->password))->toBeTrue()->and($u->password_must_change)->toBeFalse()
        ->and(array_column(P::eventosDaLoja($loja), 'type'))->toContain('login_activated');

    ativar($codigo, 'outra senha bem comprida')->assertRedirect('/ativar')->assertSessionHasErrors('token');
    expect(usuarioDoLink($loja, $pedido['adminEmail'])->password)->toBe($u->password);
    $this->post('/login', ['email' => $pedido['adminEmail'], 'password' => SENHA_NOVA])->assertSessionHasNoErrors();
    $this->assertAuthenticated();
});

it('depois de criada a senha, reenviar o cadastro nao a troca nem gera outro link, mesmo sem ela ter entrado', function (bool $comLink) {
    $pedido = pedidoComLink();
    $r = cadastrarComLink($pedido)->assertStatus(201);
    ativar((string) $r->json('activationToken'))->assertRedirect(route('login'));
    $senha = usuarioDoLink((int) $r->json('storeId'), $pedido['adminEmail'])->password;

    cadastrarComLink(array_merge($pedido, ['activation' => $comLink]))->assertStatus(200)
        ->assertJson(['temporaryPassword' => null, 'activationToken' => null, 'accessCreatedAt' => $r->json('accessCreatedAt')]);
    expect(usuarioDoLink((int) $r->json('storeId'), $pedido['adminEmail'])->password)->toBe($senha);
})->with([true, false]);

it('link novo cancela o anterior, e a senha temporaria cancela os dois', function () {
    $pedido = pedidoComLink();
    $primeiro = (string) cadastrarComLink($pedido)->json('activationToken');
    $segundo = (string) cadastrarComLink($pedido)->assertStatus(200)->json('activationToken');
    expect($segundo)->not->toBe($primeiro);
    ativar($primeiro)->assertSessionHasErrors('token');

    cadastrarComLink(array_merge($pedido, ['activation' => false]))->assertStatus(200);
    ativar($segundo)->assertSessionHasErrors('token');
});

it('recusa link vencido, inventado, de loja suspensa e de quem ja entrou, sempre com a mesma resposta', function (string $caso) {
    $pedido = pedidoComLink();
    $r = cadastrarComLink($pedido)->assertStatus(201);
    [$loja, $codigo] = [(int) $r->json('storeId'), (string) $r->json('activationToken')];
    if ($caso === 'vencido') {
        $this->travel(73)->hours();
    } elseif ($caso === 'inventado') {
        $codigo = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    } elseif ($caso === 'loja suspensa') {
        $suspensa = SF::loja('suspended')['store'];
        ProvisionConnection::context()->run($suspensa, function () use ($suspensa, &$codigo) {
            $id = ProvisionConnection::get()->table('users')->insertGetId(['store_id' => $suspensa, 'name' => 'Dona', 'email' => 'sus'.bin2hex(random_bytes(5)).'@teste.local',
                'password' => 'x', 'status' => 'active', 'password_must_change' => true]);
            $codigo = ActivationLink::issue($suspensa, (int) $id);
        });
    } else {
        F::em($loja, fn () => DB::table('users')->where('email', $pedido['adminEmail'])->update(['last_login_at' => now()->format('Y-m-d H:i:sP')]));
    }
    $senha = usuarioDoLink($loja, $pedido['adminEmail'])->password;
    ativar($codigo)->assertRedirect('/ativar')->assertSessionHasErrors('token');
    $erro = (string) session('errors')->first('token');

    expect($erro)->toStartWith('Este link venceu ou já foi usado.')->and(usuarioDoLink($loja, $pedido['adminEmail'])->password)->toBe($senha);
})->with(['vencido', 'inventado', 'loja suspensa', 'ja entrou']);

it('a loja com link pendente pode ser excluida, e o link morre com ela', function () {
    $pedido = pedidoComLink();
    $resposta = cadastrarComLink($pedido)->assertStatus(201);

    cadastrarComLink(['action' => 'delete-store', 'clientId' => $pedido['clientId'], 'operator' => 'master.7'], '/platform/stores/delete')
        ->assertOk()->assertJson(['storeId' => $resposta->json('storeId')]);

    expect(ProvisionConnection::get()->table('login_activations')->where('store_id', $resposta->json('storeId'))->count())->toBe(0);
    ativar((string) $resposta->json('activationToken'))->assertSessionHasErrors('token');
});

it('senha curta ou diferente nao gasta o link', function () {
    $pedido = pedidoComLink();
    $codigo = (string) cadastrarComLink($pedido)->json('activationToken');
    ativar($codigo, 'curta')->assertSessionHasErrors('password');
    ativar($codigo, SENHA_NOVA, 'outra coisa comprida')->assertSessionHasErrors('password');
    ativar('curto')->assertSessionHasErrors('token');
    ativar($codigo)->assertRedirect(route('login'));
});

it('a contagem e so do link: outros envios do mesmo endereco nao gastam as tentativas', function () {
    for ($i = 0; $i < 12; $i++) {
        $this->postJson('/csp-report', ['csp-report' => ['violated-directive' => 'img-src']]);
    }
    ativar(str_repeat('a', 43))->assertRedirect('/ativar')->assertSessionHasErrors('token');
});

it('10 tentativas por minuto', function () {
    for ($i = 0; $i < 10; $i++) {
        ativar(str_repeat('a', 43))->assertSessionHasErrors('token');
    }
    ativar(str_repeat('a', 43))->assertStatus(429);
});

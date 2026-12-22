<?php

use App\Domain\Identity\Models\User;
use App\Domain\Stores\ProvisionConnection;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\Support\AuthFixture as A;
use Tests\Support\PlatformFixture as P;
use Tests\Support\RlsFixture as F;

// D-96 (PLATFORM_API.md 3.1.2): o mesmo e-mail de login so entra em outra loja se o Master liberar; no login, escolhe a loja.
const SEGREDO_LIBERACAO = 'segredo-de-teste-da-liberacao-com-mais-de-32';

beforeEach(function () {
    A::isolarCache();
    config(['tecnocel.provision.secret' => SEGREDO_LIBERACAO]);
    $this->withoutMiddleware(PreventRequestForgery::class);
});

/**
 * @param  array<string, mixed>  $corpo
 * @return TestResponse<Response>
 */
function pedidoDoMaster(string $caminho, array $corpo, string $segredo = SEGREDO_LIBERACAO): TestResponse
{
    $cru = json_encode($corpo, JSON_THROW_ON_ERROR);
    $data = (string) time();
    $nonce = bin2hex(random_bytes(16));

    return test()->call('POST', $caminho, [], [], [], [
        'CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'HTTP_X_TECNOCEL_TIMESTAMP' => $data,
        'HTTP_X_TECNOCEL_NONCE' => $nonce, 'HTTP_X_TECNOCEL_SIGNATURE' => hash_hmac('sha256', $data."\n".$nonce."\n".$cru, $segredo),
    ], $cru);
}

function liberar(int $loja, string $email): void
{
    ProvisionConnection::context()->run($loja, fn () => ProvisionConnection::get()->table('login_email_releases')->insert(['store_id' => $loja, 'email' => $email]));
}

/** @return array{0: User, 1: User} o mesmo dono nas lojas A e B */
function donoDeDuasLojas(string $senhaB = A::SENHA): array
{
    $a = A::usuario(F::LOJA_A);
    liberar(F::LOJA_B, $a->email);

    return [$a, A::usuario(F::LOJA_B, ['email' => $a->email, 'password' => $senhaB])];
}

it('sem liberacao o banco recusa, a liberacao vale so para aquela loja e so para aquele e-mail', function () {
    $a = A::usuario(F::LOJA_A);
    $outro = A::usuario(F::LOJA_A);
    expect(fn () => A::usuario(F::LOJA_B, ['email' => $a->email]))->toThrow(QueryException::class, 'users_email_unique');

    liberar(F::LOJA_B, $a->email);
    expect(A::usuario(F::LOJA_B, ['email' => $a->email])->id)->not->toBe($a->id)
        ->and(fn () => A::usuario(F::LOJA_B, ['email' => $a->email]))->toThrow(QueryException::class, 'users_store_email_unique')
        ->and(fn () => A::usuario(F::LOJA_B, ['email' => $outro->email]))->toThrow(QueryException::class, 'users_email_unique')
        ->and(fn () => A::usuario(A::SUSPENSA, ['email' => $a->email]))->toThrow(QueryException::class, 'users_email_unique');
});

it('trocar o e-mail por um de outra loja tambem e recusado, e o app nao ve nem grava liberacao', function () {
    $a = A::usuario(F::LOJA_A);
    $b = A::usuario(F::LOJA_B);

    expect(fn () => F::em(F::LOJA_B, fn () => DB::table('users')->where('id', $b->id)->update(['email' => $a->email])))->toThrow(QueryException::class, 'users_email_unique')
        ->and(fn () => F::em(F::LOJA_B, fn () => DB::table('login_email_releases')->count()))->toThrow(QueryException::class)
        ->and(fn () => F::em(F::LOJA_B, fn () => DB::table('login_email_releases')->insert(['store_id' => F::LOJA_B, 'email' => $a->email])))->toThrow(QueryException::class);
});

it('mesma senha nas duas lojas: pergunta a loja antes de entrar e entra so na escolhida', function () {
    [$a, $b] = donoDeDuasLojas();

    $this->post('/login', ['email' => $a->email, 'password' => A::SENHA])->assertRedirect('/entrar/loja');
    expect(auth()->check())->toBeFalse()->and(session('tenancy.store_id'))->toBeNull();
    $this->get('/painel')->assertRedirect('/login');
    $this->get('/entrar/loja')->assertOk()->assertSee('Em qual você quer entrar agora?');

    $this->post('/entrar/loja', ['store' => F::LOJA_B])->assertRedirect('/painel');
    expect(auth()->id())->toBe($b->id)->and(session('tenancy.store_id'))->toBe(F::LOJA_B)
        ->and(A::recarregar($a)->last_login_at)->toBeNull()
        ->and(session('login.store_choice'))->toBeNull();
});

it('senhas diferentes: cada senha entra direto na sua loja; senha errada nao diz nada sobre as lojas', function () {
    [$a, $b] = donoDeDuasLojas('Outra-Senha-Da-Loja-B-9');

    $this->post('/login', ['email' => $a->email, 'password' => 'errada-errada'])->assertSessionHasErrors(['email' => 'E-mail ou senha incorretos.']);
    $this->get('/entrar/loja')->assertRedirect('/login');
    $this->post('/login', ['email' => $a->email, 'password' => 'Outra-Senha-Da-Loja-B-9'])->assertRedirect('/painel');
    expect(auth()->id())->toBe($b->id)->and(session('tenancy.store_id'))->toBe(F::LOJA_B);
});

it('a verificacao em duas etapas continua obrigatoria, a da loja escolhida', function () {
    [$a, $b] = donoDeDuasLojas();
    $segredo = A::ativarMfa($b);

    $this->post('/login', ['email' => $a->email, 'password' => A::SENHA]);
    $this->post('/entrar/loja', ['store' => F::LOJA_B])->assertRedirect('/two-factor-challenge');
    expect(auth()->check())->toBeFalse();
    $this->post('/two-factor-challenge', ['code' => A::codigoAtual($segredo)])->assertRedirect('/painel');
    expect(auth()->id())->toBe($b->id);
});

it('nao entra em loja fora das opcoes, sem senha antes, com escolha vencida, ja usada ou com a senha trocada no meio', function () {
    [$a, $b] = donoDeDuasLojas();
    $entrar = fn () => $this->post('/login', ['email' => $a->email, 'password' => A::SENHA])->assertRedirect('/entrar/loja');
    $recusa = function (int $loja): void {
        $this->post('/entrar/loja', ['store' => $loja])->assertRedirect('/login');
        expect(auth()->check())->toBeFalse()->and(session('tenancy.store_id'))->toBeNull();
    };

    $recusa(F::LOJA_A);
    $entrar();
    $recusa(A::SUSPENSA);
    $recusa(F::LOJA_A);
    $entrar();
    session()->put('login.store_choice.at', time() - 301);
    $recusa(F::LOJA_A);
    $entrar();
    F::em(F::LOJA_B, fn () => User::query()->findOrFail($b->id)->forceFill(['password' => 'Trocada-No-Meio-123'])->save());
    $recusa(F::LOJA_B);
});

it('Master: cadastra a segunda loja com o mesmo e-mail so quando libera, e o evento fica registrado sem o e-mail', function () {
    $dono = A::usuario(F::LOJA_A);
    $pedido = ['clientId' => random_int(1_000_000, 900_000_000), 'storeName' => P::nomeUnico('Segunda Loja'), 'adminName' => 'Dona da Loja',
        'adminEmail' => $dono->email, 'apiKey' => 'rk_live_'.bin2hex(random_bytes(32)), 'operator' => 'master.7'];

    pedidoDoMaster('/platform/stores', $pedido)->assertStatus(409)->assertJson(['code' => 'email_taken']);
    pedidoDoMaster('/platform/stores', $pedido + ['allowSharedEmail' => 'sim'])->assertStatus(409);
    $loja = (int) pedidoDoMaster('/platform/stores', $pedido + ['allowSharedEmail' => true])->assertStatus(201)->json('storeId');

    $eventos = A::eventos($loja, 'login_email_released');
    expect($eventos)->toHaveCount(1)->and($eventos[0]->context)->not->toContain('@');
});

it('Master: libera para loja que ja existe; sem assinatura, sem loja ou com dado invalido, recusa', function () {
    $dono = A::usuario(F::LOJA_A);
    $cliente = random_int(1_000_000, 900_000_000);
    $loja = (int) pedidoDoMaster('/platform/stores', ['clientId' => $cliente, 'storeName' => P::nomeUnico('Loja Liberar'), 'adminName' => 'Dona da Loja',
        'adminEmail' => 'x'.bin2hex(random_bytes(5)).'@teste.local', 'apiKey' => 'rk_live_'.bin2hex(random_bytes(32)), 'operator' => 'master.7'])->json('storeId');
    $pedido = ['action' => 'release-email', 'clientId' => $cliente, 'email' => strtoupper($dono->email), 'operator' => 'master.7'];
    $rota = '/platform/stores/release-email';

    pedidoDoMaster($rota, $pedido, str_repeat('x', 40))->assertStatus(401);
    foreach ([['action' => 'delete-store'], ['email' => 'nada'], ['clientId' => 0], ['operator' => 'a@b.com']] as $troca) {
        pedidoDoMaster($rota, array_merge($pedido, $troca))->assertStatus(422);
    }
    pedidoDoMaster($rota, array_merge($pedido, ['clientId' => 999_999_999_999]))->assertStatus(404);
    expect(fn () => A::usuario($loja, ['email' => $dono->email]))->toThrow(QueryException::class);

    pedidoDoMaster($rota, $pedido)->assertOk()->assertExactJson(['released' => true]);
    pedidoDoMaster($rota, $pedido)->assertOk();
    expect(A::usuario($loja, ['email' => $dono->email])->store_id)->toBe($loja)
        ->and(A::eventos($loja, 'login_email_released'))->toHaveCount(1);
});

<?php

use App\Domain\Identity\Enums\Role;
use App\Domain\SupportMode\Data\SupportSession;
use App\Support\Tenancy\SetStoreContext;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\Support\AuthFixture as A;
use Tests\Support\PlatformFixture as P;
use Tests\Support\RlsFixture;
use Tests\Support\RoleFixture;
use Tests\Support\SupportFixture as S;

// Fase 4, lote 4.3 (D-81, T-21): entrada pelo link do Master e saida. Token resgatado com a chave da loja do cliente,
// fora de transacao; qualquer falha recusa sem abrir sessao.

beforeEach(fn () => A::isolarCache());

/**
 * @param  array{client: int}  $loja
 * @return TestResponse<Response>
 */
function entrar(array $loja, string $token = S::TOKEN): TestResponse
{
    return test()->post('/suporte/entrar', ['token' => $token, 'cliente' => $loja['client']]);
}

/** @return list<object> */
function sessoesDe(int $loja): array
{
    return RlsFixture::em($loja, fn () => DB::table('support_sessions')->get()->all());
}

it('a tela de entrada abre sem login e nao leva o token na URL', function () {
    $this->get('/suporte/entrar')->assertOk()->assertSee('data-suporte-entrar', false)->assertSee('Confirmando o acesso');
});

it('resgata com a chave da loja do cliente, entra como Suporte da loja e registra na Auditoria', function () {
    $loja = S::loja();
    $chamadas = [];
    S::master(['support.redeem' => fn () => S::resgate(77)], $chamadas);

    entrar($loja)->assertRedirect(route('painel'));

    expect($chamadas)->toHaveCount(1)->and($chamadas[0][0])->toBe('support.redeem')
        ->and($chamadas[0][1])->toBe(['token' => S::TOKEN])->and($chamadas[0][2])->toBe('Bearer '.$loja['key']);
    $user = Auth::user();
    expect($user->isSupport())->toBeTrue()->and($user->store_id)->toBe($loja['store'])
        ->and(session(SetStoreContext::SESSION_KEY))->toBe($loja['store']);
    $sessao = SupportSession::from(session()->driver());
    expect($sessao->masterId)->toBe(77)->and($sessao->adminEmail)->toBe('dono@painel.teste')->and($sessao->mode)->toBe('leitura');
    $linhas = sessoesDe($loja['store']);
    expect($linhas)->toHaveCount(1)->and($linhas[0]->platform_admin_email)->toBe('dono@painel.teste')->and($linhas[0]->ended_at)->toBeNull();
    $auditoria = RlsFixture::em($loja['store'], fn () => DB::table('audit_entries')->get()->all());
    expect($auditoria)->toHaveCount(1)->and($auditoria[0]->action)->toBe('support_started')
        ->and($auditoria[0]->subject_label)->toBe('dono@painel.teste')->and($auditoria[0]->support_session_id)->toBe($linhas[0]->id);
    expect(collect(P::eventosDaLoja($loja['store']))->pluck('type'))->toContain('support_session_started')->not->toContain('login_succeeded');
});

it('cliente sem loja ligada, ou loja suspensa, nao chama o Master', function (string $caso) {
    $loja = $caso === 'suspensa' ? S::loja('suspended') : ['client' => 999_999_999, 'store' => 0];
    $chamadas = [];
    S::master(['support.redeem' => fn () => S::resgate()], $chamadas);

    entrar($loja)->assertOk()->assertSee('Link de suporte inválido');
    expect($chamadas)->toBe([])->and(Auth::check())->toBeFalse();
})->with(['sem ligacao', 'suspensa']);

it('token recusado pelo Master, ou resposta fora do contrato, nao abre sessao', function (Closure $resposta) {
    $loja = S::loja();
    S::master(['support.redeem' => $resposta]);

    entrar($loja)->assertOk()->assertSee('Link de suporte inválido');
    expect(Auth::check())->toBeFalse()->and(sessoesDe($loja['store']))->toBe([])
        ->and(collect(P::eventosDaLoja($loja['store']))->pluck('type'))->toContain('support_entry_rejected');
})->with([
    'nao existe' => [fn () => Http::response(['error' => ['message' => 'x']], 404)],
    'ja usado' => [fn () => Http::response(['error' => ['message' => 'x']], 409)],
    'vencido' => [fn () => Http::response(['error' => ['message' => 'x']], 403)],
    'sem e-mail' => [fn () => array_merge(S::resgate(), ['platformAdminEmail' => 'nao-e-email'])],
    'ja vencido no prazo' => [fn () => array_merge(S::resgate(), ['expiresAt' => 1000])],
    'id invalido' => [fn () => array_merge(S::resgate(), ['supportSessionId' => '7'])],
]);

it('Master fora do ar recusa com aviso de indisponivel', function (Closure $resposta) {
    $loja = S::loja();
    S::master(['support.redeem' => $resposta]);

    entrar($loja)->assertOk()->assertSee('Não foi possível confirmar o acesso');
    expect(Auth::check())->toBeFalse()->and(sessoesDe($loja['store']))->toBe([]);
})->with([
    'rede' => [fn () => throw new ConnectionException('fora')],
    '500' => [fn () => Http::response('erro', 500)],
]);

it('token em formato errado nao chega ao Master', function () {
    $loja = S::loja();
    $chamadas = [];
    S::master(['support.redeem' => fn () => S::resgate()], $chamadas);

    $this->from('/suporte/entrar')->post('/suporte/entrar', ['token' => 'curto', 'cliente' => $loja['client']])->assertRedirect('/suporte/entrar');
    $this->post('/suporte/entrar', ['token' => S::TOKEN.'<script>', 'cliente' => $loja['client']])->assertRedirect();
    expect($chamadas)->toBe([]);
});

it('quem estava logado no navegador sai antes: o suporte nunca herda a conta', function () {
    $loja = S::loja();
    S::master(['support.redeem' => fn () => S::resgate()]);
    $func = RoleFixture::usuario([Role::Administrator], RlsFixture::LOJA_A);

    $this->actingAs($func)->withSession(A::sessaoDe($func));
    entrar($loja)->assertRedirect(route('painel'));
    expect(Auth::user()->isSupport())->toBeTrue()->and(Auth::id())->not->toBe($func->id)
        ->and(session(SetStoreContext::SESSION_KEY))->toBe($loja['store']);
});

it('sair avisa o Master, fecha a sessao uma vez e desloga', function () {
    $loja = S::loja();
    $chamadas = [];
    S::master(['support.redeem' => fn () => S::resgate(91), 'support.end' => fn () => ['ok' => true]], $chamadas);
    entrar($loja);

    $this->post('/suporte/sair')->assertOk()->assertSee('Sessão de suporte encerrada');
    expect(Auth::check())->toBeFalse()->and($chamadas[1][0])->toBe('support.end')->and($chamadas[1][1])->toBe(['supportSessionId' => 91])
        ->and($chamadas[1][2])->toBe('Bearer '.$loja['key']);
    expect(sessoesDe($loja['store'])[0]->ended_at)->not->toBeNull();
    $acoes = RlsFixture::em($loja['store'], fn () => DB::table('audit_entries')->orderBy('id')->pluck('action')->all());
    expect($acoes)->toBe(['support_started', 'support_ended']);

    $this->post('/suporte/sair')->assertOk();
    expect(RlsFixture::em($loja['store'], fn () => DB::table('audit_entries')->count()))->toBe(2);
});

it('a mesma sessao do Master nao entra duas vezes', function () {
    $loja = S::loja();
    S::master(['support.redeem' => fn () => S::resgate(91)]);
    entrar($loja)->assertRedirect(route('painel'));
    entrar($loja)->assertOk()->assertSee('Link de suporte inválido');
    expect(sessoesDe($loja['store']))->toHaveCount(1);
});

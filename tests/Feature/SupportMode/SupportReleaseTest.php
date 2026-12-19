<?php

use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Stock\Actions\AdjustStock;
use App\Domain\Stock\Actions\UpdateStockItem;
use App\Domain\SupportMode\SupportAccess;
use App\Livewire\SupportMode\Release;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\RlsFixture;
use Tests\Support\RoleFixture;
use Tests\Support\StockFixture;
use Tests\Support\SupportFixture as S;

// Fase 4, lote 4.6 (D-85): faixa "O suporte esta conectado" para o administrador, liberacao de uma area por vez com a
// senha dele, desfazer sem senha, tudo na Auditoria; o livro do estoque e a Auditoria mostram o e-mail do suporte.

beforeEach(fn () => A::isolarCache());

/** @return array{loja: array{store: int, client: int, key: string}, admin: User} */
function lojaComSuporte(bool $entrar = true): array
{
    $loja = S::loja();
    $admin = RoleFixture::usuario([Role::Administrator], $loja['store']);
    S::master(['support.redeem' => fn () => S::resgate(55), 'support.checkSession' => fn () => ['active' => true, 'mode' => 'alteracao']]);
    if ($entrar) {
        test()->post('/suporte/entrar', ['token' => S::TOKEN, 'cliente' => $loja['client']])->assertRedirect();
    }
    C::como($admin);

    return ['loja' => $loja, 'admin' => $admin];
}

/** Tela de liberacao no contexto da loja (como a requisicao real), com o administrador logado. */
/** @param  array{store: int, client: int, key: string}  $loja */
function liberacao(array $loja, User $admin, Closure $passos): void
{
    RlsFixture::em($loja['store'], function () use ($admin, $passos): void {
        test()->actingAs($admin);
        $passos(Livewire::test(Release::class));
    });
}

function sessaoLocal(int $loja): int
{
    return RlsFixture::em($loja, fn () => (int) DB::table('support_sessions')->value('id'));
}

it('sem suporte conectado a faixa do administrador fica escondida; atendente nem tem a faixa', function () {
    ['loja' => $loja] = lojaComSuporte(entrar: false);

    $this->get('/painel')->assertOk()->assertSee('data-suporte-admin', false)->assertDontSee('dono@painel.teste');
    expect(preg_match('/<div class="faixa-suporte faixa-suporte-admin"[^>]*\shidden/', $this->get('/painel')->getContent()))->toBe(1);
    $this->getJson('/suporte/status')->assertOk()->assertExactJson(['conectado' => false, 'email' => null]);

    C::como(RoleFixture::usuario([Role::Attendant], $loja['store']));
    $this->get('/painel')->assertOk()->assertDontSee('data-suporte-admin', false);
    $this->getJson('/suporte/status')->assertForbidden();
    $this->get('/suporte/liberar')->assertForbidden();
});

it('com o suporte conectado o administrador ve a faixa com o e-mail e a consulta leve responde', function () {
    lojaComSuporte();

    $html = $this->get('/painel')->assertOk()->assertSee('O suporte do')->assertSee('dono@painel.teste')->getContent();
    expect(preg_match('/<div class="faixa-suporte faixa-suporte-admin"[^>]*\shidden/', $html))->toBe(0);
    $this->getJson('/suporte/status')->assertOk()->assertExactJson(['conectado' => true, 'email' => 'dono@painel.teste']);
    $this->get('/suporte/liberar')->assertOk()->assertSee('dono@painel.teste')->assertSee('Dados dos clientes');
});

it('libera uma area com a senha do administrador e registra; senha errada ou area estranha nao liberam', function () {
    ['loja' => $loja, 'admin' => $admin] = lojaComSuporte();
    $grants = fn () => RlsFixture::em($loja['store'], fn () => DB::table('support_grants')->whereNull('revoked_at')->pluck('area')->all());

    liberacao($loja, $admin, fn ($t) => $t->set('area', 'customers')->set('password', 'errada')->call('release')->assertHasErrors('senha'));
    liberacao($loja, $admin, fn ($t) => $t->set('area', 'users')->set('password', A::SENHA)->call('release')->assertHasErrors('area'));
    expect($grants())->toBe([]);

    liberacao($loja, $admin, fn ($t) => $t->set('area', 'customers')->set('password', A::SENHA)->call('release')->assertHasNoErrors()
        ->assertSee('Dados dos clientes liberado para o suporte.'));
    expect($grants())->toBe(['customers']);
    $auditoria = RlsFixture::em($loja['store'], fn () => DB::table('audit_entries')->where('action', 'support_area_released')->first());
    expect($auditoria->user_id)->toBe($admin->id)->and($auditoria->subject_id)->toBe(sessaoLocal($loja['store']))
        ->and(json_decode($auditoria->changes, true)['area']['para'])->toBe('Dados dos clientes');

    liberacao($loja, $admin, fn ($t) => $t->set('area', 'customers')->set('password', A::SENHA)->call('release'));
    expect(RlsFixture::em($loja['store'], fn () => DB::table('audit_entries')->where('action', 'support_area_released')->count()))->toBe(1);
});

it('desfaz sem senha e registra; depois de cinco senhas erradas pede para esperar', function () {
    ['loja' => $loja, 'admin' => $admin] = lojaComSuporte();
    liberacao($loja, $admin, fn ($t) => $t->set('area', 'finance')->set('password', A::SENHA)->call('release'));

    liberacao($loja, $admin, fn ($t) => $t->call('revoke', 'finance')->assertSee('Financeiro: liberação desfeita.'));
    expect(RlsFixture::em($loja['store'], fn () => DB::table('support_grants')->whereNull('revoked_at')->count()))->toBe(0)
        ->and(RlsFixture::em($loja['store'], fn () => DB::table('audit_entries')->where('action', 'support_area_revoked')->count()))->toBe(1);

    foreach (range(1, 5) as $_) {
        liberacao($loja, $admin, fn ($t) => $t->set('area', 'settings')->set('password', 'errada')->call('release'));
    }
    liberacao($loja, $admin, fn ($t) => $t->set('area', 'settings')->set('password', A::SENHA)->call('release')
        ->assertHasErrors(['senha' => 'Muitas tentativas. Espere um minuto e tente de novo.']));
});

it('sem suporte conectado nao ha o que liberar', function () {
    ['loja' => $loja, 'admin' => $admin] = lojaComSuporte(entrar: false);
    $this->get('/suporte/liberar')->assertOk()->assertSee('Nenhum suporte conectado agora.');
    liberacao($loja, $admin, fn ($t) => $t->set('area', 'finance')->set('password', A::SENHA)->call('release')->assertHasErrors('area'));
});

it('o suporte nunca abre a tela de liberacao, nem com Configuracoes liberada', function () {
    ['loja' => $loja, 'admin' => $admin] = lojaComSuporte(entrar: false);
    $this->post('/suporte/entrar', ['token' => S::TOKEN, 'cliente' => $loja['client']])->assertRedirect();
    $sessao = sessaoLocal($loja['store']);
    RlsFixture::em($loja['store'], fn () => DB::table('support_grants')->insert(['store_id' => $loja['store'], 'support_session_id' => $sessao,
        'area' => 'settings', 'granted_by_user_id' => $admin->id, 'granted_at' => now()]));

    $this->get('/loja/dados')->assertOk();
    $this->get('/suporte/liberar')->assertForbidden();
    $this->getJson('/suporte/status')->assertForbidden();
});

it('o livro do estoque e a Auditoria mostram o e-mail de quem do suporte fez', function () {
    ['loja' => $loja, 'admin' => $admin] = lojaComSuporte();
    $item = StockFixture::item($admin, 5);
    $suporte = RlsFixture::em($loja['store'], fn () => User::query()->where('kind', 'support')->firstOrFail());
    app(SupportAccess::class)->start(sessaoLocal($loja['store']), true, true);
    RlsFixture::em($loja['store'], function () use ($suporte, $item): void {
        app(UpdateStockItem::class)->handle($suporte, $item->id, '20,00', '77,00', '', '');
        app(AdjustStock::class)->handle($suporte, $item->id, '-1', 'Contagem');
    });
    app()->forgetScopedInstances();

    $this->get('/estoque/'.$item->public_id)->assertOk()->assertSee('por Suporte (dono@painel.teste)');
    $this->get('/auditoria')->assertOk()->assertSee('Suporte (dono@painel.teste)');
    $this->get('/auditoria?fonte=estoque')->assertOk()->assertSee('Suporte (dono@painel.teste)');
});

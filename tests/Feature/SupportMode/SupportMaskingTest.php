<?php

use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Models\User;
use App\Domain\SupportMode\SupportMasking;
use Illuminate\Support\Facades\DB;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture;
use Tests\Support\FinanceFixture;
use Tests\Support\RlsFixture;
use Tests\Support\RoleFixture;
use Tests\Support\ServiceOrderFixture;
use Tests\Support\SupportFixture as S;

// Fase 4, lote 4.5 (D-82, D-85): o suporte ve o cliente mascarado ("Ma*** S***", "(85) *****-**12") enquanto o
// administrador nao libera "Dados dos clientes"; depois de liberar, ve normal; quem e da loja nunca ve mascara.

beforeEach(fn () => A::isolarCache());

/** @return array{loja: array{store: int, client: int, key: string}, admin: User, os: string} */
function lojaComCliente(): array
{
    $loja = S::loja();
    $admin = RoleFixture::usuario([Role::Administrator], $loja['store']);
    $cliente = CustomerFixture::criar($loja['store'], 'Maria Aparecida Silva', '(85) 99876-5412', 'Mora perto da praça');
    $os = ServiceOrderFixture::criar($loja['store'], [], $cliente, $admin);
    S::master(['support.redeem' => fn () => S::resgate(55), 'support.checkSession' => fn () => ['active' => true, 'mode' => 'leitura']]);

    return ['loja' => $loja, 'admin' => $admin, 'os' => $os->public_id];
}

it('mascara nome com as iniciais e telefone com DDD e final', function () {
    ['loja' => $loja] = lojaComCliente();
    $this->post('/suporte/entrar', ['token' => S::TOKEN, 'cliente' => $loja['client']])->assertRedirect();

    expect(SupportMasking::name('Maria Aparecida Silva'))->toBe('Ma*** A*** S***')
        ->and(SupportMasking::name('  Zé  '))->toBe('Zé***')
        ->and(SupportMasking::phone('(85) 99876-5412'))->toBe('(85) *****-**12')
        ->and(SupportMasking::phone('5585998765412'))->toBe('(85) *****-**12')
        ->and(SupportMasking::phone('12'))->toBe('*****12')
        ->and(SupportMasking::hidden('Rua tal'))->toBeNull();
});

it('o suporte ve a OS com o cliente mascarado, sem endereco nem observacao', function () {
    ['loja' => $loja, 'os' => $os] = lojaComCliente();
    $this->post('/suporte/entrar', ['token' => S::TOKEN, 'cliente' => $loja['client']])->assertRedirect();

    $resposta = $this->get('/ordens/'.$os)->assertOk()
        ->assertSee('Ma*** A*** S***')->assertSee('(85) *****-**12')
        ->assertDontSee('Maria')->assertDontSee('99876')->assertDontSee('-5412')->assertDontSee('Mora perto');
    // O final do telefone nao aparece solto; dentro de um codigo aleatorio da pagina (uuid, chave) os mesmos digitos sao acaso.
    expect((string) $resposta->getContent())->not->toMatch('/(?<![0-9A-Za-z-])5412(?![0-9A-Za-z-])/');
    $this->get('/ordens')->assertOk()->assertSee('Ma*** A*** S***')->assertDontSee('Aparecida');
});

it('com "Dados dos clientes" liberado o suporte ve o cliente; desfeita a liberacao, volta a mascara', function () {
    ['loja' => $loja, 'admin' => $admin, 'os' => $os] = lojaComCliente();
    $this->post('/suporte/entrar', ['token' => S::TOKEN, 'cliente' => $loja['client']])->assertRedirect();
    $sessao = RlsFixture::em($loja['store'], fn () => (int) DB::table('support_sessions')->value('id'));
    $grant = RlsFixture::em($loja['store'], fn () => DB::table('support_grants')->insertGetId([
        'store_id' => $loja['store'], 'support_session_id' => $sessao, 'area' => 'customers', 'granted_by_user_id' => $admin->id, 'granted_at' => now(),
    ]));

    $this->get('/ordens/'.$os)->assertOk()->assertSee('Maria Aparecida Silva')->assertSee('(85) 99876-5412');
    $this->get('/clientes')->assertOk()->assertSee('Maria Aparecida Silva');

    RlsFixture::em($loja['store'], fn () => DB::table('support_grants')->where('id', $grant)->update(['revoked_at' => now(), 'revoked_by_user_id' => $admin->id]));
    $this->get('/ordens/'.$os)->assertOk()->assertDontSee('Maria')->assertSee('Ma*** A*** S***');
    $this->get('/clientes')->assertForbidden();
});

it('o suporte nao ve o link do cliente nem o comprovante assinado, mesmo com os clientes liberados', function () {
    ['loja' => $loja, 'admin' => $admin, 'os' => $publico] = lojaComCliente();
    RlsFixture::em($loja['store'], function () use ($loja, $admin, $publico): void {
        $id = (int) DB::table('service_orders')->where('public_id', $publico)->value('id');
        DB::table('service_order_tracking_links')->insert(['store_id' => $loja['store'], 'service_order_id' => $id, 'created_by_user_id' => $admin->id]);
        DB::table('service_order_signatures')->insert(['store_id' => $loja['store'], 'service_order_id' => $id, 'signer_name' => 'Joaquim Assinante',
            'signature_sealed' => 'x', 'signature_sha256' => str_repeat('0', 64), 'recorded_by_user_id' => $admin->id]);
    });
    $this->post('/suporte/entrar', ['token' => S::TOKEN, 'cliente' => $loja['client']])->assertRedirect();
    $fechado = function () use ($publico): void {
        $this->get('/ordens/'.$publico)->assertOk()->assertDontSee('Joaquim')->assertDontSee('data-comprovante', false)
            ->assertDontSee('/acompanhar/', false)->assertDontSee('wa.me', false);
        $this->get('/ordens/'.$publico.'/comprovante-entrada')->assertForbidden();
    };
    $fechado();
    RlsFixture::em($loja['store'], fn () => DB::table('support_grants')->insert(['store_id' => $loja['store'], 'support_session_id' => (int) DB::table('support_sessions')->value('id'),
        'area' => 'customers', 'granted_by_user_id' => $admin->id, 'granted_at' => now()]));
    $fechado();
});

it('quem e da loja nunca ve mascara', function () {
    ['loja' => $loja, 'os' => $os] = lojaComCliente();
    $atendente = RoleFixture::usuario([Role::Attendant], $loja['store']);
    $this->withSession(A::sessaoDe($atendente))->get('/ordens/'.$os)->assertOk()->assertSee('Maria Aparecida Silva')->assertSee('(85) 99876-5412');
});

it('com "Configuracoes" liberada o suporte abre os dados da loja sem pedir senha, sem a tela de senha', function () {
    ['loja' => $loja, 'admin' => $admin] = lojaComCliente();
    $this->post('/suporte/entrar', ['token' => S::TOKEN, 'cliente' => $loja['client']])->assertRedirect();
    $this->get('/loja/dados')->assertForbidden();

    $sessao = RlsFixture::em($loja['store'], fn () => (int) DB::table('support_sessions')->value('id'));
    RlsFixture::em($loja['store'], fn () => DB::table('support_grants')->insert([
        'store_id' => $loja['store'], 'support_session_id' => $sessao, 'area' => 'settings', 'granted_by_user_id' => $admin->id, 'granted_at' => now(),
    ]));
    $this->get('/loja/dados')->assertOk();
    $this->get('/usuarios/novo')->assertForbidden();
    $this->get('/relatorios')->assertForbidden();
});

it('OS entregue: quem retirou, quem aprovou e a lista de garantias tambem saem mascarados para o suporte', function () {
    $loja = S::loja();
    $admin = RoleFixture::usuario([Role::Administrator], $loja['store']);
    $os = FinanceFixture::entregue($admin, $loja['store']);
    $cliente = RlsFixture::em($loja['store'], fn () => DB::table('customers')->where('id', $os->customer_id)->first(['name', 'phone']));
    S::master(['support.redeem' => fn () => S::resgate(55), 'support.checkSession' => fn () => ['active' => true, 'mode' => 'leitura']]);
    $this->post('/suporte/entrar', ['token' => S::TOKEN, 'cliente' => $loja['client']])->assertRedirect();

    $this->get('/ordens/'.$os->public_id)->assertOk()->assertSee('Retirado por: Ma*** d*** S***')
        ->assertDontSee('Maria da Silva')->assertDontSee($cliente->name)->assertDontSee($cliente->phone);
    $this->get('/garantias')->assertOk()->assertDontSee($cliente->name)->assertDontSee('Maria da Silva');
    $this->get('/ordens/'.$os->public_id.'/termo-garantia')->assertOk();
});

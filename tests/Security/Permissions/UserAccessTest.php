<?php

use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Tests\Support\AuthFixture as A;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;

beforeEach(function () {
    A::isolarCache();
    $this->withoutMiddleware(PreventRequestForgery::class);
});

function como(User $user, bool $senhaRecente = true): void
{
    test()->withSession($senhaRecente ? A::sessaoDe($user) : [A::chaveDaSessao() => $user->id, 'tenancy.store_id' => $user->store_id])->actingAs($user);
}

it('administrador com MFA lista so os usuarios da propria loja', function () {
    $adm = R::usuario([Role::Administrator]);
    $outro = R::usuario([Role::Attendant], F::LOJA_A, mfa: false, atributos: ['name' => 'Colega da Loja A']);
    $deB = R::usuario([Role::Attendant], F::LOJA_B, mfa: false, atributos: ['name' => 'Estranho da Loja B']);
    como($adm);

    $this->get('/usuarios')->assertOk()->assertSee('Colega da Loja A')->assertDontSee('Estranho da Loja B')->assertDontSee($deB->email);
});

it('atendente e tecnico nao acessam a gestao de usuarios (403), nem a tela de criar', function () {
    foreach ([Role::Attendant, Role::Technician] as $papel) {
        $user = R::usuario([$papel], mfa: false);
        como($user);

        $this->get('/usuarios')->assertForbidden();
        $this->get('/usuarios/novo')->assertForbidden();
    }
});

it('visitante sem login e levado ao login', function () {
    $this->get('/usuarios')->assertRedirect('/login');
});

it('IDOR: abrir usuario de outra loja responde 404, e o proprio usuario de outra loja nao aparece', function () {
    $adm = R::usuario([Role::Administrator]);
    $deB = R::usuario([Role::Attendant], F::LOJA_B, mfa: false);
    como($adm);

    $this->get("/usuarios/{$deB->id}/editar")->assertNotFound();
});

it('editar usuario da propria loja funciona para o administrador', function () {
    $adm = R::usuario([Role::Administrator]);
    $colega = R::usuario([Role::Technician], mfa: false);
    como($adm);

    $this->get("/usuarios/{$colega->id}/editar")->assertOk()->assertSee('Salvar papéis');
});

it('administrador sem MFA so alcanca o cadastro do TOTP e o logout', function () {
    $adm = R::usuario([Role::Administrator], mfa: false);
    como($adm);

    $this->get('/painel')->assertRedirect('/conta/seguranca');
    $this->get('/usuarios')->assertRedirect('/conta/seguranca');
    $this->get('/usuarios/novo')->assertRedirect('/conta/seguranca');
    $this->get('/conta/seguranca')->assertOk()->assertSee('exige verificação em duas etapas');
    $this->post('/logout')->assertRedirect();
    expect(auth()->check())->toBeFalse();
});

it('o endpoint do Livewire tambem e barrado para administrador sem MFA', function () {
    $adm = R::usuario([Role::Administrator], mfa: false);
    como($adm);

    $this->postJson(route('default-livewire.update'), ['components' => []])->assertForbidden();
});

it('apos ativar o MFA o administrador acessa o painel; atendente sem MFA nunca foi barrado', function () {
    $adm = R::usuario([Role::Administrator], mfa: false);
    $atd = R::usuario([Role::Attendant], mfa: false);
    como($atd);
    $this->get('/painel')->assertOk();

    A::ativarMfa($adm);
    como(A::recarregar($adm));
    $this->get('/painel')->assertOk()->assertSee('>Usuários</a>', false);
});

it('REAUTH: sem senha recente, criar e editar pedem a confirmacao de senha', function () {
    $adm = R::usuario([Role::Administrator]);
    $colega = R::usuario([Role::Technician], mfa: false);
    como($adm, senhaRecente: false);

    $this->get('/usuarios/novo')->assertRedirect('/user/confirm-password');
    $this->get("/usuarios/{$colega->id}/editar")->assertRedirect('/user/confirm-password');
    $this->get('/usuarios')->assertOk();
});

it('a CSP traz nonce por requisicao e o estilo da tela usa o mesmo nonce', function () {
    $adm = R::usuario([Role::Administrator]);
    como($adm);

    $r1 = $this->get('/usuarios')->assertOk();
    preg_match("/'nonce-([^']+)'/", (string) $r1->headers->get('Content-Security-Policy'), $m1);
    $r2 = $this->get('/usuarios');
    preg_match("/'nonce-([^']+)'/", (string) $r2->headers->get('Content-Security-Policy'), $m2);

    expect($m1[1])->not->toBe($m2[1])
        ->and($r1->getContent())->toContain('nonce="'.$m1[1].'"')
        ->and((string) $r1->headers->get('Content-Security-Policy'))->not->toContain('unsafe-inline')->not->toContain("'unsafe-eval'");   // D-53: 'wasm-unsafe-eval' e permitido; o eval de JavaScript nao
});

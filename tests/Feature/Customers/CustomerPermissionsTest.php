<?php

use App\Domain\Identity\Enums\Role;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\RoleFixture as R;

// PERMISSIONS_MATRIX: customers.view e customers.manage (administrador e atendente); store.settings.manage (administrador).
beforeEach(function () {
    A::isolarCache();
});

it('administrador e atendente acessam clientes; tecnico recebe 403', function () {
    $c = C::criar();
    foreach ([[Role::Administrator, true], [Role::Attendant, true], [Role::Technician, false]] as [$papel, $pode]) {
        C::como(R::usuario([$papel], mfa: $papel === Role::Administrator));
        foreach (['/clientes', '/clientes/novo', '/clientes/'.$c->public_id, '/clientes/'.$c->public_id.'/editar'] as $url) {
            $this->get($url)->assertStatus($pode ? 200 : 403);
        }
    }
});

it('o menu mostra Clientes por permissao e Dados da loja so ao administrador', function () {
    C::como(R::usuario([Role::Administrator]));
    $this->get('/painel')->assertSee('>Clientes</a>', false)->assertSee('>Dados da loja</a>', false);
    C::como(R::usuario([Role::Attendant], mfa: false));
    $this->get('/painel')->assertSee('>Clientes</a>', false)->assertDontSee('Dados da loja');
    C::como(R::usuario([Role::Technician], mfa: false));
    $this->get('/painel')->assertDontSee('>Clientes</a>', false)->assertDontSee('Dados da loja');
});

it('so o administrador abre a tela de dados da loja', function () {
    C::como(R::usuario([Role::Administrator]));
    $this->get('/loja/dados')->assertOk()->assertSee('Nome fantasia');
    C::como(R::usuario([Role::Attendant], mfa: false));
    $this->get('/loja/dados')->assertForbidden();
});

it('visitante sem login e levado ao login', function () {
    $this->get('/clientes')->assertRedirect('/login');
});

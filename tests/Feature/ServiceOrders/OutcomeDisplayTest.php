<?php

use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\RoleFixture as R;
use Tests\Support\TransitionFixture as X;

// D-02 (lote 6.2, achado do teste de navegador): a tela da OS mostra o desfecho junto do status, para o balcao saber
// que "pronto para retirada" e devolucao sem conserto; antes da retirada nao ha desfecho.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

it('a tela da OS mostra "Devolvido sem conserto" ou "Consertado" a partir de pronto para retirada, e nada antes', function () {
    $admin = X::admin();
    C::como($admin);
    $tec = X::tecnico();
    $recusada = X::levar(X::os(tecnico: $tec), 'pronto_sem_conserto');
    $consertada = X::levar(X::os(tecnico: $tec), 'pronto_consertado');
    $emConserto = X::levar(X::os(tecnico: $tec), 'em_conserto');

    $this->get('/ordens/'.$recusada->getRouteKey())->assertOk()->assertSee('Desfecho: Devolvido sem conserto');
    $this->get('/ordens/'.$consertada->getRouteKey())->assertOk()->assertSee('Desfecho: Consertado');
    $this->get('/ordens/'.$emConserto->getRouteKey())->assertOk()->assertDontSee('Desfecho:');
});

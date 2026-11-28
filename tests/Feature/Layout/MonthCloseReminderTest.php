<?php

use App\Domain\Identity\Enums\Role;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\TransitionFixture as X;

// D-68: lembrete de fechamento do mes no painel, ao lado do titulo. Aparece a partir do dia 1 para quem ve relatorios,
// aponta o mes que acabou e some so para quem fechou no "x", so naquele mes.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

afterEach(fn () => Carbon::setTestNow());

function noDia(string $dia): void
{
    Carbon::setTestNow(CarbonImmutable::parse($dia.' 09:00', 'America/Fortaleza')->utc());
}

it('no dia 1 o administrador ve o lembrete do mes que acabou, com o link para o relatorio desse mes', function () {
    noDia('2027-03-01');
    C::como(X::admin());

    $this->get('/painel')->assertOk()->assertSeeHtml('data-lembrete-fechamento')
        ->assertSee('Fechamento do mês')->assertSee('Confira as informações de fevereiro de 2027.')
        ->assertSee('/relatorios?ano=2027&amp;mes=2', false)->assertSee('Fechar o lembrete de fechamento do mês');
});

it('o x esconde so para quem fechou e so neste mes; no mes seguinte volta', function () {
    $admin = X::admin();
    $outro = X::admin();
    noDia('2027-04-01');
    C::como($admin);
    $this->post(route('painel.fechamento.fechar'))->assertRedirect(route('painel'));
    $this->post(route('painel.fechamento.fechar'))->assertRedirect(route('painel'));   // repetir nao quebra

    C::como($admin);
    $this->get('/painel')->assertDontSeeHtml('data-lembrete-fechamento');
    noDia('2027-04-20');
    C::como($admin);
    $this->get('/painel')->assertDontSeeHtml('data-lembrete-fechamento');
    C::como($outro);
    $this->get('/painel')->assertSeeHtml('data-lembrete-fechamento');
    noDia('2027-05-01');
    C::como($admin);
    $this->get('/painel')->assertSeeHtml('data-lembrete-fechamento')->assertSee('abril de 2027');
});

it('atendente e tecnico nao veem o lembrete nem podem fecha-lo', function () {
    noDia('2027-06-01');
    foreach ([R::usuario([Role::Attendant], F::LOJA_A, mfa: false), X::tecnico()] as $ator) {
        C::como($ator);
        $this->get('/painel')->assertOk()->assertDontSeeHtml('data-lembrete-fechamento');
        C::como($ator);
        $this->post(route('painel.fechamento.fechar'))->assertForbidden();
    }
});

it('o relatorio abre no mes do endereco; mes fora do formato fica no mes atual', function () {
    noDia('2027-03-01');
    C::como(X::admin());
    $this->get('/relatorios?ano=2027&mes=2')->assertOk()->assertSee('Fevereiro de 2027');
    C::como(X::admin());
    $this->get('/relatorios?ano=2027&mes=13')->assertOk()->assertSee('Março de 2027');
});

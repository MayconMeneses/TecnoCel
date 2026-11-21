<?php

use App\Domain\Identity\Enums\Role;
use App\Domain\ServiceOrders\Actions\SearchServiceOrders;
use App\Domain\ServiceOrders\Enums\ServiceOrderTransition;
use App\Livewire\ServiceOrders\Index;
use App\Livewire\ServiceOrders\Show;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\QuoteFixture as Q;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\TransitionFixture as X;

// G2-10 (OS-D11): tecnico ve so as OS atribuidas e nunca valores; fila "sem tecnico" para quem atribui.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

it('tecnico: OS nao atribuida (de outro tecnico ou sem tecnico) some da lista e o detalhe responde 404', function () {
    $tec = X::tecnico();
    $outro = X::tecnico();
    $minha = X::os(F::LOJA_A, $tec);
    $dele = X::os(F::LOJA_A, $outro);
    $livre = X::os();
    C::como($tec);

    $html = $this->get('/ordens?view=lista')->assertOk()->getContent();
    expect($html)->toContain($minha->protocol())->not->toContain($dele->protocol())->not->toContain($livre->protocol());
    $this->get('/ordens/'.$minha->public_id)->assertOk();
    $this->get('/ordens/'.$dele->public_id)->assertNotFound();
    $this->get('/ordens/'.$livre->public_id)->assertNotFound();

    F::em(F::LOJA_A, function () use ($tec, $dele): void {
        $this->actingAs($tec);
        Livewire::test(Show::class, ['order' => $dele])->assertNotFound();
        $lista = Livewire::withQueryParams(['view' => 'lista'])->test(Index::class)->assertDontSee($dele->protocol());
        expect($lista)->not->toBeNull();
    });
});

it('tecnico: a lista de OS vem filtrada na consulta, mesmo pedindo a fila sem tecnico', function () {
    $tec = X::tecnico();
    X::os(F::LOJA_A, $tec);
    X::os();

    F::em(F::LOJA_A, function () use ($tec): void {
        $porTecnico = app(SearchServiceOrders::class)->handle($tec, semTecnico: true);
        $todas = app(SearchServiceOrders::class)->handle($tec);
        expect($porTecnico->items())->toHaveCount(1)->and($todas->items())->toHaveCount(1)
            ->and($todas->items()[0]->assigned_technician_id)->toBe($tec->id);
    });
});

it('tecnico nao ve valores: nem o HTML do detalhe nem o da lista contem o orcamento e os totais', function () {
    $adm = X::admin();
    $tec = X::tecnico();
    $os = X::os(F::LOJA_A, $tec);
    $os = X::agir($tec, $os, ServiceOrderTransition::StartDiagnosis);
    Q::enviar($adm, Q::rascunho($adm, $os, Q::dados([Q::linha('Servico especial', '1', '1234,56')])));
    C::como($tec);

    foreach (['/ordens/'.$os->public_id, '/ordens'] as $url) {
        $html = $this->get($url)->assertOk()->getContent();
        expect($html)->not->toContain('1234,56')->not->toContain('1.234,56')->not->toContain('1234.56')
            ->not->toContain('R$')->not->toContain('Servico especial')->not->toContain('/orcamento');
    }
    $this->get('/ordens/'.$os->public_id.'/orcamento')->assertForbidden();
});

it('tecnico ve so o nome do cliente: sem telefone nem link para o cadastro', function () {
    $tec = X::tecnico();
    $cliente = C::criar(F::LOJA_A);
    $os = S::criar(F::LOJA_A, [], $cliente);
    S::atribuir($os, $tec);
    C::como($tec);

    $html = $this->get('/ordens/'.$os->public_id)->assertOk()->getContent();
    expect($html)->toContain($cliente->name)->not->toContain('Telefone:')->not->toContain('/clientes/');
});

it('atendente e administrador veem o link Orcamento e o telefone; papel acumulado tecnico+atendente ve tudo', function () {
    $os = X::os();
    foreach ([[Role::Attendant], [Role::Administrator], [Role::Technician, Role::Attendant]] as $papeis) {
        C::como(R::usuario($papeis, F::LOJA_A, mfa: in_array(Role::Administrator, $papeis, true)));
        $html = $this->get('/ordens/'.$os->public_id)->assertOk()->getContent();
        expect($html)->toContain('/orcamento')->toContain('Telefone:');
    }
});

it('fila sem tecnico: so aparece para quem atribui e lista as OS sem tecnico (exclui as com tecnico)', function () {
    $atd = R::usuario([Role::Attendant], F::LOJA_A, mfa: false);
    $livre = X::os();
    $comTec = X::os(F::LOJA_A, X::tecnico());

    F::em(F::LOJA_A, function () use ($atd, $livre, $comTec): void {
        $this->actingAs($atd);
        // Busca pelo numero dentro da fila: o banco de teste acumula OS sem tecnico de outras rodadas, e a primeira
        // pagina deixava de mostrar a OS nova (fila em ordem de chegada).
        Livewire::withQueryParams(['view' => 'lista'])->test(Index::class)->assertSee('Sem técnico (fila de atribuição)')
            ->set('assignment', 'none')
            ->set('search', (string) $livre->number)->assertSee($livre->protocol())
            ->set('search', (string) $comTec->number)->assertDontSee($comTec->protocol());
    });
    C::como(X::tecnico());
    $this->get('/ordens?view=lista')->assertOk()->assertDontSee('fila de atribuição');
});

it('isolamento: OS e tecnico de outra loja nao aparecem no detalhe nem na lista de tecnicos', function () {
    $atd = R::usuario([Role::Attendant], F::LOJA_A, mfa: false);
    $tecB = R::usuario([Role::Technician], F::LOJA_B, mfa: false, atributos: ['name' => 'Tecnico Outra Loja '.bin2hex(random_bytes(6))]);
    $osB = X::os(F::LOJA_B, $tecB);
    $os = X::os();
    C::como($atd);

    $this->get('/ordens/'.$osB->public_id)->assertNotFound();
    $html = $this->get('/ordens/'.$os->public_id)->assertOk()->getContent();
    expect($html)->not->toContain($tecB->name);
});

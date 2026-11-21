<?php

use App\Domain\Identity\Enums\Role;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;

// PERMISSIONS_MATRIX secao 5: criar (administrador, atendente), ver tudo, ver so atribuidas (tecnico).
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

it('administrador e atendente criam e veem todas as OS pela Policy', function () {
    $osDeOutro = S::criar(F::LOJA_A);
    foreach ([Role::Administrator, Role::Attendant] as $papel) {
        $user = R::usuario([$papel]);
        F::em(F::LOJA_A, function () use ($user, $osDeOutro, $papel): void {
            $os = ServiceOrder::query()->findOrFail($osDeOutro->id);
            expect($user->can('viewAny', ServiceOrder::class))->toBeTrue("{$papel->value} viewAny")
                ->and($user->can('create', ServiceOrder::class))->toBeTrue("{$papel->value} create")
                ->and($user->can('view', $os))->toBeTrue("{$papel->value} view");
        });
    }
});

it('tecnico lista, mas nao cria, e so ve as OS atribuidas a ele', function () {
    $tecnico = R::usuario([Role::Technician], F::LOJA_A, mfa: false);
    $atribuida = S::criar(F::LOJA_A);
    $livre = S::criar(F::LOJA_A);
    S::atribuir($atribuida, $tecnico);

    F::em(F::LOJA_A, function () use ($tecnico, $atribuida, $livre): void {
        expect($tecnico->can('viewAny', ServiceOrder::class))->toBeTrue()
            ->and($tecnico->can('create', ServiceOrder::class))->toBeFalse()
            ->and($tecnico->can('view', ServiceOrder::query()->findOrFail($atribuida->id)))->toBeTrue()
            ->and($tecnico->can('view', ServiceOrder::query()->findOrFail($livre->id)))->toBeFalse();
    });
    C::como($tecnico);
    $this->get('/ordens/'.$atribuida->public_id)->assertOk();
    // Matriz secao 5: OS de outro tecnico ou sem tecnico responde 404 (nao confirma que existe).
    $this->get('/ordens/'.$livre->public_id)->assertNotFound();
    $this->get('/ordens/nova')->assertForbidden();
    $html = $this->get('/ordens?view=lista')->assertOk()->getContent();
    expect($html)->toContain($atribuida->protocol())->not->toContain('>'.$livre->protocol().'<');
});

it('tecnico sem nenhuma OS atribuida ve a lista vazia (OS sem tecnico nao aparecem)', function () {
    $tecnico = R::usuario([Role::Technician], F::LOJA_A, mfa: false);
    S::criar(F::LOJA_A);
    C::como($tecnico);

    $this->get('/ordens?view=lista')->assertOk()->assertSee('Nenhuma ordem de serviço ainda.');
});

it('papel acumulado tecnico + atendente ve todas (view_all vence a restricao)', function () {
    $misto = R::usuario([Role::Technician, Role::Attendant], F::LOJA_A, mfa: false);
    $livre = S::criar(F::LOJA_A);

    F::em(F::LOJA_A, fn () => expect($misto->can('view', ServiceOrder::query()->findOrFail($livre->id)))->toBeTrue());
});

it('usuario sem papel nao entra em nenhuma tela de OS; visitante vai para o login', function () {
    $semPapel = R::usuario([], F::LOJA_A, mfa: false);
    $os = S::criar(F::LOJA_A);
    $cliente = C::criar(F::LOJA_A);

    $this->get('/ordens')->assertRedirect();
    C::como($semPapel);
    foreach (['/ordens', '/ordens/nova', '/ordens/'.$os->public_id, '/clientes/'.$cliente->public_id.'/ordens/nova'] as $url) {
        $this->get($url)->assertForbidden();
    }
});

it('usuario inativo nao ve nem abre OS', function () {
    $inativo = R::usuario([Role::Attendant], F::LOJA_A, mfa: false, atributos: ['status' => 'inactive']);

    F::em(F::LOJA_A, function () use ($inativo): void {
        expect($inativo->can('viewAny', ServiceOrder::class))->toBeFalse()->and($inativo->can('create', ServiceOrder::class))->toBeFalse();
    });
});

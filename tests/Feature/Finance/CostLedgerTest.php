<?php

use App\Domain\Finance\Actions\RecordServiceOrderCost;
use App\Domain\Finance\Actions\VoidServiceOrderCost;
use App\Domain\Finance\Enums\CostKind;
use App\Domain\Finance\Models\ServiceOrderCost;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\RecentPasswordRequiredException;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Livewire\Finance\Costs;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\TransitionFixture as X;

// Lote 3.1 (FIN-003, T-11, OS-005 parcial): livro de custos diretos da OS, lancamento e anulacao, permissoes e tela.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

function lancarCusto(User $ator, ServiceOrder $os, string $tipo = 'part', string $descricao = 'Tela OLED', string $qtd = '1', string $valor = '180,00'): ServiceOrderCost
{
    return F::em($os->store_id, fn () => app(RecordServiceOrderCost::class)->handle($ator, $os->id, $tipo, $descricao, $qtd, $valor));
}

function anularCusto(User $ator, ServiceOrderCost $c, string $motivo = 'Lançado em duplicidade'): ServiceOrderCost
{
    return F::em($c->store_id, fn () => app(VoidServiceOrderCost::class)->handle($ator, $c->id, $motivo));
}

it('administrador lanca custo: categoria, quantidade, valor exato, quem registrou e data do servidor', function () {
    $admin = X::admin();
    $os = X::os(F::LOJA_A, X::tecnico());

    $c = lancarCusto($admin, $os, 'third_party_service', '  Micro solda   na placa ', '2', '1.234,56');

    expect($c->kind)->toBe(CostKind::ThirdPartyService)->and($c->description)->toBe('Micro solda na placa')
        ->and($c->quantity)->toBe(2)->and($c->amount->toDecimalString())->toBe('1234.56')
        ->and($c->recorded_by_user_id)->toBe($admin->id)->and($c->incurred_at->diffInSeconds(now(), true))->toBeLessThan(60)
        ->and($c->voided_at)->toBeNull();
});

it('entrada invalida e recusada por campo e nada e gravado', function () {
    $admin = X::admin();
    $os = X::os();

    try {
        lancarCusto($admin, $os, 'brinde', 'x', '0', '100.000,01');
        $this->fail('esperava ValidationException');
    } catch (ValidationException $e) {
        expect(array_keys($e->errors()))->toEqualCanonicalizing(['kind', 'description', 'quantity', 'amount']);
    }
    foreach (['-1,00', 'abc', '1.234', '10,999'] as $valor) {
        expect(fn () => lancarCusto($admin, $os, valor: $valor))->toThrow(ValidationException::class);
    }
    expect(F::em(F::LOJA_A, fn () => ServiceOrderCost::query()->where('service_order_id', $os->id)->count()))->toBe(0);
});

it('so cost.record lanca: atendente e tecnico atribuido recebem 403', function () {
    $tec = X::tecnico();
    $os = X::os(F::LOJA_A, $tec);

    expect(fn () => lancarCusto(S::atendente(), $os))->toThrow(AuthorizationException::class)
        ->and(fn () => lancarCusto($tec, $os))->toThrow(AuthorizationException::class);
});

it('OS de outra loja responde como inexistente e nada e gravado', function () {
    $osB = X::os(F::LOJA_B);
    $admin = X::admin();

    expect(fn () => F::em(F::LOJA_A, fn () => app(RecordServiceOrderCost::class)->handle($admin, $osB->id, 'part', 'Tela', '1', '10,00')))
        ->toThrow(ModelNotFoundException::class);
});

it('anular grava quem, quando e motivo; a linha fica no livro; segunda anulacao e recusada', function () {
    $admin = X::admin();
    $c = lancarCusto($admin, X::os());

    $anulado = anularCusto($admin, $c);

    expect($anulado->voided_by_user_id)->toBe($admin->id)->and($anulado->voided_reason)->toBe('Lançado em duplicidade')
        ->and($anulado->voided_at)->not->toBeNull()->and($anulado->amount->toDecimalString())->toBe('180.00');
    expect(fn () => anularCusto($admin, $anulado))->toThrow(ValidationException::class, 'já foi anulado');
});

it('anular exige senha recente (REAUTH), cost.void e motivo', function () {
    $admin = X::admin();
    $c = lancarCusto($admin, X::os());

    expect(fn () => anularCusto(S::atendente(), $c))->toThrow(AuthorizationException::class)
        ->and(fn () => anularCusto($admin, $c, ' '))->toThrow(ValidationException::class);
    R::senhaVencida();
    expect(fn () => anularCusto($admin, $c))->toThrow(RecentPasswordRequiredException::class);
    expect(F::em(F::LOJA_A, fn () => ServiceOrderCost::query()->findOrFail($c->id)->voided_at))->toBeNull();
});

it('tela: administrador lanca, ve o total sem os anulados e anula com motivo', function () {
    $admin = X::admin();
    $os = X::os();
    $c = lancarCusto($admin, $os, valor: '100,00');

    F::em(F::LOJA_A, function () use ($admin, $os, $c): void {
        $this->actingAs($admin);
        $tela = Livewire::test(Costs::class, ['orderId' => $os->id])->assertSeeHtml('Total de custos: <strong>R$ 100,00</strong>');
        $tela->set('kind', 'other')->set('description', 'Frete da peça')->set('amount', '25,50')->call('record')
            ->assertHasNoErrors()->assertSee('Custo lançado.')->assertSeeHtml('<strong>R$ 125,50</strong>');
        $tela->set("voidReasons.{$c->id}", 'Valor errado')->call('void', $c->id)->assertHasNoErrors()
            ->assertSee('Custo anulado.')->assertSee('Motivo: Valor errado')->assertSeeHtml('<strong>R$ 25,50</strong>');
        $tela->call('record')->assertHasErrors(['kind', 'description', 'amount']);
    });
});

it('tela: anular sem senha recente leva a confirmacao de senha e nao anula', function () {
    $admin = X::admin();
    $os = X::os();
    $c = lancarCusto($admin, $os);
    R::senhaVencida();

    F::em(F::LOJA_A, function () use ($admin, $os, $c): void {
        $this->actingAs($admin);
        Livewire::test(Costs::class, ['orderId' => $os->id])->set("voidReasons.{$c->id}", 'Valor errado')
            ->call('void', $c->id)->assertRedirect(route('password.confirm'));
    });
    expect(F::em(F::LOJA_A, fn () => ServiceOrderCost::query()->findOrFail($c->id)->voided_at))->toBeNull();
});

it('visibilidade: atendente e tecnico nao veem o bloco nem valores de custo; o administrador ve', function () {
    $admin = X::admin();
    $tec = X::tecnico();
    $os = X::os(F::LOJA_A, $tec);
    lancarCusto($admin, $os, descricao: 'Bateria original', valor: '987,65');
    $url = '/ordens/'.$os->public_id;

    foreach ([S::atendente(), $tec] as $quem) {
        C::como($quem);
        expect($this->get($url)->assertOk()->getContent())->not->toContain('Custos da ordem')->not->toContain('987,65')->not->toContain('Bateria original');
    }
    C::como($admin);
    expect($this->get($url)->assertOk()->getContent())->toContain('Custos da ordem')->toContain('R$ 987,65');

    F::em(F::LOJA_A, function () use ($tec, $os): void {
        $this->actingAs($tec);
        Livewire::test(Costs::class, ['orderId' => $os->id])->assertForbidden();
    });
});

it('custo de uma OS nao e anulado pela tela de outra OS (id de custo trocado responde 404)', function () {
    $admin = X::admin();
    $osA = X::os();
    $osOutra = X::os();
    $c = lancarCusto($admin, $osOutra);

    F::em(F::LOJA_A, function () use ($admin, $osA, $c): void {
        $this->actingAs($admin);
        Livewire::test(Costs::class, ['orderId' => $osA->id])->set("voidReasons.{$c->id}", 'Valor errado')->call('void', $c->id)->assertNotFound();
    });
    expect(F::em(F::LOJA_A, fn () => ServiceOrderCost::query()->findOrFail($c->id)->voided_at))->toBeNull();
});

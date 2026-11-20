<?php

use App\Domain\Finance\Actions\RecordStoreExpense;
use App\Domain\Finance\Actions\RecordStoreSale;
use App\Domain\Finance\Actions\VoidStoreEntry;
use App\Domain\Finance\Models\StoreExpense;
use App\Domain\Finance\Models\StoreSale;
use App\Domain\Identity\RecentPasswordRequiredException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Tests\Support\AuthFixture as A;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\TransitionFixture as X;

// D-42: despesas gerais (so administrador) e vendas avulsas de pecas e acessorios (administrador e atendente);
// anular so administrador, com senha recente e motivo; tecnico nao faz nada disso.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

$hoje = fn (): string => now('America/Fortaleza')->format('Y-m-d');

it('administrador lanca despesa com o dia escolhido; atendente e tecnico nao lancam', function () use ($hoje) {
    $admin = X::admin();
    $d = F::em(F::LOJA_A, fn () => app(RecordStoreExpense::class)->handle($admin, 'energy', 'Conta de luz', '312,40', $hoje()));
    expect($d->amount->cents())->toBe(31240)->and($d->category->label())->toBe('Energia')
        ->and($d->spent_at->timezone('America/Fortaleza')->format('Y-m-d H:i'))->toBe($hoje().' 12:00');

    foreach ([S::atendente(), X::tecnico()] as $u) {   // criados fora do contexto da loja
        expect(fn () => F::em(F::LOJA_A, fn () => app(RecordStoreExpense::class)->handle($u, 'energy', 'Luz', '10,00', $hoje())))->toThrow(AuthorizationException::class);
    }
});

it('despesa: data no futuro, valor zero, categoria e descricao invalidas sao recusadas', function () {
    $amanha = now('America/Fortaleza')->addDay()->format('Y-m-d');
    $admin = X::admin();
    try {
        F::em(F::LOJA_A, fn () => app(RecordStoreExpense::class)->handle($admin, 'cafe', 'X', '0,00', $amanha));
        $chaves = [];
    } catch (ValidationException $e) {
        $chaves = array_keys($e->errors());
    }
    expect($chaves)->toEqualCanonicalizing(['category', 'description', 'amount', 'day']);
});

it('atendente lanca venda: total e custo total calculados no servidor; custo e opcional; tecnico nao vende', function () {
    [$atd, $admin, $tec] = [S::atendente(), X::admin(), X::tecnico()];
    $v = F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)->handle($atd, 'accessory', 'Película 3D', '3', '25,00', '8,00', 'cash'));
    expect($v->amount->cents())->toBe(7500)->and($v->cost_amount?->cents())->toBe(2400)->and($v->method->value)->toBe('cash');

    $semCusto = F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)->handle($admin, 'part', 'Conector de carga', '1', '60,00', '', 'pix'));
    expect($semCusto->unit_cost)->toBeNull()->and($semCusto->cost_amount)->toBeNull();

    expect(fn () => F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)->handle($tec, 'part', 'Tela', '1', '10,00', '', 'pix')))->toThrow(AuthorizationException::class);
});

it('anular: so administrador, com senha recente e motivo, uma vez; outra loja responde 404', function () use ($hoje) {
    [$atd, $admin, $adminB] = [S::atendente(), X::admin(), X::admin(F::LOJA_B)];
    $v = F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)->handle($atd, 'part', 'Bateria', '1', '90,00', '', 'pix'));
    $anular = fn ($ator, string $motivo = 'Lançada em dobro', string $modelo = StoreSale::class, ?int $id = null) => F::em(F::LOJA_A, fn () => app(VoidStoreEntry::class)->handle($ator, $modelo, $id ?? $v->id, $motivo));

    expect(fn () => $anular($atd))->toThrow(AuthorizationException::class);
    expect(fn () => $anular($admin, ' '))->toThrow(ValidationException::class, 'motivo');
    $anulada = $anular($admin);
    expect($anulada->voided_at)->not->toBeNull()->and($anulada->voided_reason)->toBe('Lançada em dobro');
    expect(fn () => $anular($admin))->toThrow(ValidationException::class, 'já foi anulado');

    $dB = F::em(F::LOJA_B, fn () => app(RecordStoreExpense::class)->handle($adminB, 'rent', 'Aluguel B', '100,00', $hoje()));
    expect(fn () => $anular($admin, 'Teste', StoreExpense::class, $dB->id))->toThrow(ModelNotFoundException::class);
});

it('anular sem senha recente pede a senha de novo', function () {
    $admin = X::admin();
    $v = F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)->handle($admin, 'part', 'Bateria', '1', '90,00', '', 'pix'));
    R::senhaVencida();

    expect(fn () => F::em(F::LOJA_A, fn () => app(VoidStoreEntry::class)->handle($admin, StoreSale::class, $v->id, 'Duplicada')))->toThrow(RecentPasswordRequiredException::class);
});

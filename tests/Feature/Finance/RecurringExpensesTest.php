<?php

use App\Domain\AuditTrail\Models\AuditEntry;
use App\Domain\Finance\Actions\AdjustRecurringExpense;
use App\Domain\Finance\Actions\CreateRecurringExpense;
use App\Domain\Finance\Actions\EndRecurringExpense;
use App\Domain\Finance\Actions\PostRecurringExpenses;
use App\Domain\Finance\Actions\VoidStoreEntry;
use App\Domain\Finance\Models\StoreExpense;
use App\Domain\Finance\Models\StoreRecurringExpense;
use App\Domain\Identity\Models\User;
use App\Livewire\Finance\RecurringExpenses;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\TransitionFixture as X;

// D-51: despesas fixas lancadas sozinhas no dia do vencimento (uma por mes, sem duplicar), reajuste anual com aviso e
// historico na auditoria; so administrador. Datas por travelTo num ano aleatorio (o banco de teste guarda execucoes).
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
    $this->ano = random_int(2200, 2900);
});

afterEach(fn () => $this->travelBack());

function dataLocal(string $data): CarbonImmutable
{
    return CarbonImmutable::parse($data, 'America/Fortaleza');
}

function despesaFixa(User $admin, string $dia = '10', string $mesReajuste = '3', string $valor = '1.500,00'): StoreRecurringExpense
{
    return F::em(F::LOJA_A, fn () => app(CreateRecurringExpense::class)->handle($admin, 'rent', 'Aluguel '.bin2hex(random_bytes(3)), $valor, $dia, $mesReajuste));
}

/** @return Collection<int, StoreExpense> */
function lancamentosDaFixa(StoreRecurringExpense $f): Collection
{
    return F::em(F::LOJA_A, fn () => StoreExpense::query()->where('recurring_expense_id', $f->id)->orderBy('period_month')->get());
}

it('lanca no dia do vencimento, uma vez por mes; antes do dia nao lanca; rodar de novo nao duplica', function () {
    $admin = X::admin();
    $this->travelTo(dataLocal("{$this->ano}-01-05 09:00"));
    $f = despesaFixa($admin, '10');
    $postar = fn (string $data) => app(PostRecurringExpenses::class)->handle(F::LOJA_A, dataLocal($data));

    $postar("{$this->ano}-01-09 23:00");
    expect(lancamentosDaFixa($f))->toHaveCount(0);
    $postar("{$this->ano}-01-10 06:00");
    $postar("{$this->ano}-01-15 06:00");
    $postar("{$this->ano}-02-10 06:00");
    $l = lancamentosDaFixa($f);
    expect($l)->toHaveCount(2)->and($l[0]->amount->format())->toBe('R$ 1.500,00')
        ->and($l[0]->spent_at->timezone('America/Fortaleza')->format('Y-m-d'))->toBe("{$this->ano}-01-10")
        ->and($l[0]->recorded_by_user_id)->toBe($admin->id);
    expect(fn () => F::em(F::LOJA_A, fn () => DB::table('store_expenses')->insert([
        'store_id' => F::LOJA_A, 'category' => 'rent', 'description' => 'Dobrado', 'amount' => '1.00', 'spent_at' => now(), 'recorded_by_user_id' => $admin->id,
        'recurring_expense_id' => $f->id, 'period_month' => "{$this->ano}-01-01",
    ])))->toThrow(QueryException::class, 'store_expenses_recurring_once');
});

it('cadastro depois do vencimento comeca no mes seguinte; dia 31 vira o ultimo dia de fevereiro; anulada nao volta', function () {
    $admin = X::admin();
    $this->travelTo(dataLocal("{$this->ano}-01-20 09:00"));
    $tarde = despesaFixa($admin, '10');
    $fim = despesaFixa($admin, '31');
    // Depois do fim de fevereiro (28 ou 29 dias: o ano e sorteado e pode ser bissexto).
    app(PostRecurringExpenses::class)->handle(F::LOJA_A, dataLocal("{$this->ano}-03-01 07:00"));
    $fimFev = '02-'.dataLocal("{$this->ano}-02-01")->daysInMonth;

    expect(lancamentosDaFixa($tarde)->pluck('period_month')->map->format('m'))->toEqual(collect(['02']))
        ->and(lancamentosDaFixa($fim)->map(fn ($e) => $e->spent_at->timezone('America/Fortaleza')->format('m-d')))->toEqual(collect(['01-31', $fimFev]));
    $janeiro = lancamentosDaFixa($fim)->first();
    F::em(F::LOJA_A, fn () => app(VoidStoreEntry::class)->handle($admin, StoreExpense::class, $janeiro->id, 'Pago em dinheiro, lançado errado'));
    app(PostRecurringExpenses::class)->handle(F::LOJA_A, dataLocal("{$this->ano}-03-01 08:00"));
    expect(lancamentosDaFixa($fim))->toHaveCount(2);
});

it('reajuste: aviso no mes do reajuste; novo valor ou percentual vale dali em diante; antes e depois na auditoria', function () {
    $admin = X::admin();
    $this->travelTo(dataLocal("{$this->ano}-01-05 09:00"));
    $f = despesaFixa($admin, '10', '3', '1.000,00');
    expect($f->needsAdjustment(dataLocal("{$this->ano}-02-15")))->toBeFalse()->and($f->needsAdjustment(dataLocal("{$this->ano}-03-01")))->toBeTrue();

    $this->travelTo(dataLocal("{$this->ano}-03-02 09:00"));
    $depois = F::em(F::LOJA_A, fn () => app(AdjustRecurringExpense::class)->handle($admin, $f->id, '', '4,5'));
    expect($depois->amount->format())->toBe('R$ 1.045,00')->and($depois->needsAdjustment(dataLocal("{$this->ano}-03-20")))->toBeFalse()
        ->and($depois->needsAdjustment(dataLocal(($this->ano + 1).'-03-01')))->toBeTrue();
    $a = F::em(F::LOJA_A, fn () => AuditEntry::query()->where('action', 'recurring_expense_adjusted')->where('subject_id', $f->id)->first());
    expect($a?->changes['amount'] ?? null)->toBe(['de' => 'R$ 1.000,00', 'para' => 'R$ 1.045,00']);
    app(PostRecurringExpenses::class)->handle(F::LOJA_A, dataLocal("{$this->ano}-03-10 07:00"));
    expect(lancamentosDaFixa($f)->last()->amount->format())->toBe('R$ 1.045,00');

    $mantido = F::em(F::LOJA_A, fn () => app(AdjustRecurringExpense::class)->handle($admin, $f->id, '1.100,00', ''));
    expect($mantido->amount->format())->toBe('R$ 1.100,00')
        ->and(fn () => F::em(F::LOJA_A, fn () => app(AdjustRecurringExpense::class)->handle($admin, $f->id, '', 'abc')))->toThrow(ValidationException::class);
});

it('encerrada para de lancar; atendente nao cadastra; a tela mostra o aviso de reajuste', function () {
    $admin = X::admin();
    $this->travelTo(dataLocal("{$this->ano}-01-05 09:00"));
    $f = despesaFixa($admin, '10', '1');
    F::em(F::LOJA_A, fn () => app(EndRecurringExpense::class)->handle($admin, $f->id));
    app(PostRecurringExpenses::class)->handle(F::LOJA_A, dataLocal("{$this->ano}-02-10 07:00"));
    expect(lancamentosDaFixa($f))->toHaveCount(0)
        ->and(fn () => despesaFixa(S::atendente()))->toThrow(AuthorizationException::class);

    $this->travelTo(dataLocal(($this->ano + 1).'-01-03 09:00'));
    $g = despesaFixa($admin, '20', '2');
    $this->travelTo(dataLocal(($this->ano + 1).'-02-03 09:00'));
    F::em(F::LOJA_A, function () use ($admin, $g): void {
        $this->actingAs($admin);
        Livewire::test(RecurringExpenses::class)->assertSee($g->description)->assertSeeHtml('data-reajuste')
            ->set('newAmount.'.$g->id, '1.600,00')->call('adjust', $g->id)->assertSee('passa a R$ 1.600,00');
    });
});

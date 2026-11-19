<?php

use App\Domain\Finance\Actions\RaiseMoneyAlerts;
use Carbon\CarbonImmutable;
use Tests\Support\AuthFixture as A;
use Tests\Support\FinanceFixture as M;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\TransitionFixture as X;

// D-32 (resolve G-29, lote 6.3): estorno ou ajuste a partir de R$ 500,00 gera um alerta por usuario na janela de 15
// minutos; abaixo do valor, nada. Ano sorteado para nao contar lancamentos de outros testes.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
    $this->agora = CarbonImmutable::create(random_int(2200, 2900), 5, 20, 15, 0, 0, 'UTC');
});

afterEach(fn () => $this->travelBack());

/** @return list<array{rule: string, subject_user_id: int, count: int}> */
function varrerDinheiro(CarbonImmutable $agora, int $loja = F::LOJA_A): array
{
    test()->travelTo($agora);
    $r = F::em($loja, fn () => app(RaiseMoneyAlerts::class)->handle($loja, $agora));
    test()->travelBack();

    return $r;
}

it('estorno de R$ 499,99 nao alerta; de R$ 500,00 alerta uma vez para quem lancou, com o limite no contexto', function () {
    $admin = X::admin();
    $this->travelTo($this->agora->subMinutes(5));
    $os = M::aprovada($admin, valor: '2000,00');
    $p = M::pagar($admin, $os, '1500,00');
    M::estornar($admin, $p, '499,99');
    $this->travelBack();
    expect(varrerDinheiro($this->agora))->toBe([]);

    $this->travelTo($this->agora->subMinutes(2));
    M::estornar($admin, $p, '500,00');
    $this->travelBack();
    expect(varrerDinheiro($this->agora))->toBe([['rule' => 'large_refund_or_adjustment', 'subject_user_id' => $admin->id, 'count' => 1]])
        ->and(varrerDinheiro($this->agora->addMinutes(1)))->toBe([]);

    $alerta = collect(A::eventos(F::LOJA_A, 'security_alert_raised'))->last();
    expect(json_decode($alerta->context, true)['limit_cents'])->toBe(50000);
});

it('abatimento e acrescimo a partir de R$ 500,00 contam; fora da janela ou em outra loja, nao', function () {
    $admin = X::admin();
    $this->travelTo($this->agora->subMinutes(40));
    $velha = M::aprovada($admin, valor: '3000,00');
    M::ajustar($admin, $velha, 'discount', '800,00');
    $this->travelTo($this->agora->subMinutes(3));
    $os = M::aprovada($admin, valor: '3000,00');
    M::ajustar($admin, $os, 'discount', '600,00');
    M::ajustar($admin, $os, 'surcharge', '700,00');
    $this->travelBack();

    expect(varrerDinheiro($this->agora))->toBe([['rule' => 'large_refund_or_adjustment', 'subject_user_id' => $admin->id, 'count' => 2]])
        ->and(varrerDinheiro($this->agora, F::LOJA_B))->toBe([]);
});

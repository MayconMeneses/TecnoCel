<?php

use App\Domain\ServiceOrders\Actions\ListUpcomingDeliveries;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Tests\Support\AuthFixture as A;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\TransitionFixture as X;

// Auditoria de 2026-12-10 (item 12): as entregas so com o dia nao tiram do aviso as que tem hora.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

it('mais de 50 OS sem hora nao escondem a entrega com hora, proxima ou atrasada', function () {
    $tecnico = X::tecnico();
    $agora = CarbonImmutable::now('America/Fortaleza');
    $gravar = function (CarbonImmutable $quando) use ($tecnico, $agora): string {
        $os = S::criar();
        F::em(F::LOJA_A, fn () => DB::table('service_orders')->where('id', $os->id)->update([
            'assigned_technician_id' => $tecnico->id, 'received_at' => $agora->subDays(10)->format('Y-m-d H:i:sP'), 'expected_at' => $quando->format('Y-m-d H:i:sP')]));

        return $os->public_id;
    };
    for ($i = 0; $i < 51; $i++) {
        $gravar($agora->addHour()->setSecond(59));
        $gravar($agora->subHours(2)->setSecond(59));
    }
    $proxima = $gravar($agora->addHours(5)->setSecond(0));
    $atrasada = $gravar($agora->subHours(5)->setSecond(0));

    $ids = F::em(F::LOJA_A, fn () => array_column(app(ListUpcomingDeliveries::class)->handle($tecnico, $agora), 'id'));
    expect($ids)->toBe([$atrasada, $proxima]);
});

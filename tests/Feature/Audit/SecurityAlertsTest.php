<?php

use App\Domain\Audit\Actions\RaiseSecurityAlerts;
use App\Domain\Audit\Actions\RecordSecurityEvent;
use App\Domain\Audit\Enums\SecurityEventType as E;
use App\Domain\Audit\Jobs\ScanSecurityAlerts;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\Support\AuthFixture as A;
use Tests\Support\RlsFixture as F;

// Lote 6.3 (SEC-027, SECURITY_BASELINE secao 8): alertas por loja, numa janela de 15 minutos. Cada teste roda num
// instante sorteado (ano 2200 a 2900, mes, dia e hora) para nao contar eventos de outros testes; os eventos usam o
// relogio da aplicacao. security_events e so de insercao, entao os eventos de rodadas antigas ficam no banco: sortear
// so o ano (701 opcoes) fazia testes colidirem depois de muitas rodadas (EV-D36).
beforeEach(function () {
    A::isolarCache();
    $this->agora = CarbonImmutable::create(random_int(2200, 2900), random_int(1, 12), random_int(1, 28), random_int(1, 22), 0, 0, 'UTC');
});

afterEach(fn () => $this->travelBack());

/** Grava $n eventos do tipo na loja, ha $minutos minutos, opcionalmente de um usuario. */
function eventosDeSeguranca(CarbonImmutable $agora, int $loja, E $tipo, int $n, int $minutos = 1, ?int $usuario = null): void
{
    test()->travelTo($agora->subMinutes($minutos));
    F::em($loja, function () use ($loja, $tipo, $n, $usuario): void {
        foreach (range(1, $n) as $_) {
            app(RecordSecurityEvent::class)->handle(DB::connection(), $tipo, $loja, ['origem' => 'teste_alerta'], userId: $usuario);
        }
    });
    test()->travelBack();
}

/** @return list<array{rule: string, subject_user_id: ?int, count: int}> */
function varrerAlertas(CarbonImmutable $agora, int $loja = F::LOJA_A): array
{
    test()->travelTo($agora);
    $r = F::em($loja, fn () => app(RaiseSecurityAlerts::class)->handle($loja, $agora));
    test()->travelBack();

    return $r;
}

it('10 falhas de login da loja na janela geram um alerta critico; 9 nao geram; repetir a varredura nao duplica', function () {
    eventosDeSeguranca($this->agora, F::LOJA_A, E::LoginFailed, 9);
    expect(varrerAlertas($this->agora))->toBe([]);

    eventosDeSeguranca($this->agora, F::LOJA_A, E::LoginFailed, 1);
    expect(varrerAlertas($this->agora))->toBe([['rule' => 'login_failures', 'subject_user_id' => null, 'count' => 10]])
        ->and(varrerAlertas($this->agora->addMinutes(2)))->toBe([]);

    $alerta = collect(A::eventos(F::LOJA_A, 'security_alert_raised'))->last();
    expect($alerta->severity)->toBe('critical')
        ->and(json_decode($alerta->context, true))->toEqual(['rule' => 'login_failures', 'count' => 10, 'window_minutes' => 15, 'subject_user_id' => null]);
});

it('eventos fora da janela de 15 minutos nao contam; passada a janela, uma nova rajada alerta de novo', function () {
    eventosDeSeguranca($this->agora, F::LOJA_A, E::LoginFailed, 10, minutos: 20);
    expect(varrerAlertas($this->agora))->toBe([]);

    eventosDeSeguranca($this->agora, F::LOJA_A, E::LoginFailed, 10);
    expect(varrerAlertas($this->agora))->toHaveCount(1);
    eventosDeSeguranca($this->agora->addMinutes(30), F::LOJA_A, E::LoginFailed, 10);
    expect(varrerAlertas($this->agora->addMinutes(30)))->toHaveCount(1);
});

it('um alerta com data posterior a varredura nao conta como ja avisado (so a janela [agora - 15 min, agora])', function () {
    eventosDeSeguranca($this->agora->addDay(), F::LOJA_A, E::LoginFailed, 10);
    expect(varrerAlertas($this->agora->addDay()))->toHaveCount(1);

    eventosDeSeguranca($this->agora, F::LOJA_A, E::LoginFailed, 10);
    expect(varrerAlertas($this->agora))->toBe([['rule' => 'login_failures', 'subject_user_id' => null, 'count' => 10]]);
});

it('falhas de MFA contam por usuario: 5 do mesmo alertam com o alvo; 3 de cada um de dois usuarios nao', function () {
    $u1 = A::usuario();
    $u2 = A::usuario();
    eventosDeSeguranca($this->agora, F::LOJA_A, E::MfaFailed, 3, usuario: $u1->id);
    eventosDeSeguranca($this->agora, F::LOJA_A, E::MfaFailed, 3, usuario: $u2->id);
    expect(varrerAlertas($this->agora))->toBe([]);

    eventosDeSeguranca($this->agora, F::LOJA_A, E::MfaFailed, 2, usuario: $u1->id);
    expect(varrerAlertas($this->agora))->toBe([['rule' => 'mfa_failures', 'subject_user_id' => $u1->id, 'count' => 5]]);
});

it('mudanca de papel alerta na primeira ocorrencia; download e exportacao em massa alertam por usuario', function () {
    $u = A::usuario();
    eventosDeSeguranca($this->agora, F::LOJA_A, E::RoleGranted, 1);
    eventosDeSeguranca($this->agora, F::LOJA_A, E::AttachmentDownloaded, 50, usuario: $u->id);
    eventosDeSeguranca($this->agora, F::LOJA_A, E::ExportGenerated, 10, usuario: $u->id);

    expect(collect(varrerAlertas($this->agora))->pluck('rule')->sort()->values()->all())
        ->toBe(['mass_download', 'mass_export', 'privilege_change']);
});

it('isolamento: a rajada da loja B nao alerta na loja A, e o alerta da B fica so na B', function () {
    eventosDeSeguranca($this->agora, F::LOJA_B, E::LoginFailed, 12);
    $antesA = count(A::eventos(F::LOJA_A, 'security_alert_raised'));

    expect(varrerAlertas($this->agora, F::LOJA_A))->toBe([])
        ->and(varrerAlertas($this->agora, F::LOJA_B))->toHaveCount(1)
        ->and(count(A::eventos(F::LOJA_A, 'security_alert_raised')))->toBe($antesA);
});

it('o comando despacha um job por loja ativa, cada um com o seu store_id; o agendador roda a cada 5 minutos', function () {
    Queue::fake([ScanSecurityAlerts::class]);
    $this->artisan('security:scan-alerts')->assertSuccessful();

    Queue::assertPushed(ScanSecurityAlerts::class, fn (ScanSecurityAlerts $j) => $j->storeId() === F::LOJA_A);
    Queue::assertPushed(ScanSecurityAlerts::class, fn (ScanSecurityAlerts $j) => $j->storeId() === F::LOJA_B);
    $this->artisan('schedule:list')->expectsOutputToContain('security:scan-alerts');
});

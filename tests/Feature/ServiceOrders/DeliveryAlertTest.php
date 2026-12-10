<?php

use App\Domain\Identity\Enums\Role;
use App\Domain\ServiceOrders\Actions\BuildServiceOrderBoard;
use App\Domain\ServiceOrders\Actions\ScheduleDelivery;
use App\Domain\ServiceOrders\DeliverySlot;
use App\Domain\ServiceOrders\Exceptions\StaleServiceOrderException;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Livewire\ServiceOrders\Form;
use App\Livewire\ServiceOrders\Schedule;
use App\Support\Tenancy\SetStoreContext;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;

// D-77: entrega com dia e hora, remarcacao e a lista que alimenta o aviso de 60 minutos no topo das telas.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

/** Grava a entrega direto no banco (aceita o passado, que a tela recusa). */
function entregaEm(ServiceOrder $os, CarbonImmutable $momento): void
{
    F::em($os->store_id, fn () => DB::table('service_orders')->where('id', $os->id)->update([
        'received_at' => $momento->subDays(3)->format('Y-m-d H:i:sP'), 'expected_at' => $momento->format('Y-m-d H:i:sP'),
    ]));
}

/** @return list<string> */
function idsDoAviso(): array
{
    return array_column(test()->getJson('/ordens/entregas-proximas')->assertOk()->json('entregas'), 'id');
}

it('a OS abre com dia e hora da entrega; hora que ja passou, hora invalida e hora sem dia sao recusadas', function () {
    $cliente = C::criar(F::LOJA_A);
    $atd = S::atendente();
    $quando = CarbonImmutable::now(DeliverySlot::FUSO)->addDay()->setTime(15, 30);
    F::em(F::LOJA_A, function () use ($cliente, $atd, $quando): void {
        $this->actingAs($atd);
        $tela = fn (string $dia, string $hora) => Livewire::test(Form::class, ['customer' => $cliente])->assertSeeHtml('data-entrega-combinada')
            ->set('brand', 'Samsung')->set('model', 'Galaxy A15')->set('reportedDefect', 'Sem som')
            ->set('expectedDate', $dia)->set('expectedTime', $hora)->call('save');
        $agora = CarbonImmutable::now(DeliverySlot::FUSO);
        $tela($agora->subMinute()->format('Y-m-d'), $agora->subMinute()->format('H:i'))->assertHasErrors('expectedDate');
        $tela($quando->format('Y-m-d'), '25:00')->assertHasErrors('expectedDate');
        $tela('', '15:30')->assertHasErrors('expectedDate');
        $tela($quando->format('Y-m-d'), '15:30')->assertHasNoErrors()->assertRedirect();
    });
    $os = F::em(F::LOJA_A, fn () => ServiceOrder::query()->where('customer_id', $cliente->id)->firstOrFail());
    expect($os->expected_at?->timezone(DeliverySlot::FUSO)->format('Y-m-d H:i:s'))->toBe($quando->format('Y-m-d H:i:s'))
        ->and(DeliverySlot::label($os->expected_at))->toBe($quando->format('d/m/Y').' às 15:30');

    C::como($atd);
    $this->get('/ordens/'.$os->public_id)->assertOk()->assertSee('Entrega combinada: '.$quando->format('d/m/Y').' às 15:30');
});

it('remarcar e desmarcar pela tela mudam a OS e entram no historico', function () {
    $os = S::criar();
    $atd = S::atendente();
    $dia = CarbonImmutable::now(DeliverySlot::FUSO)->addDays(2)->format('Y-m-d');
    F::em(F::LOJA_A, function () use ($os, $atd, $dia): void {
        $this->actingAs($atd);
        Livewire::test(Schedule::class, ['orderId' => $os->id])->assertSee('Marcar a entrega')
            ->set('date', $dia)->set('time', '09:15')->call('save')->assertHasNoErrors()->assertRedirect();
        Livewire::test(Schedule::class, ['orderId' => $os->id])->assertSet('date', $dia)->assertSet('time', '09:15')->assertSee('Remarcar a entrega')
            ->set('date', '2020-01-01')->call('save')->assertHasErrors('date')
            ->set('date', '')->call('save')->assertHasErrors('date')
            ->set('time', '')->call('save')->assertHasNoErrors()->assertRedirect();
    });
    expect(F::em(F::LOJA_A, fn () => ServiceOrder::query()->findOrFail($os->id))->expected_at)->toBeNull()
        ->and(F::em(F::LOJA_A, fn () => DB::table('service_order_events')->where('service_order_id', $os->id)->where('type', 'delivery_scheduled')->count()))->toBe(2);

    C::como($atd);
    $this->get('/ordens/'.$os->public_id)->assertOk()->assertSee('Entrega marcada');
});

it('remarcar: tecnico nao pode, versao antiga e recusada, OS cancelada nao aceita e outra loja nao existe', function () {
    $tecnico = R::usuario([Role::Technician], F::LOJA_A, mfa: false);
    $os = S::criar();
    S::atribuir($os, $tecnico);
    $atd = S::atendente();
    $outra = S::atendente(F::LOJA_B);
    $dia = CarbonImmutable::now(DeliverySlot::FUSO)->addDays(2)->format('Y-m-d');
    $versao = F::em(F::LOJA_A, fn () => ServiceOrder::query()->findOrFail($os->id)->version);
    $marcar = fn ($ator, int $v) => fn () => F::em(F::LOJA_A, fn () => app(ScheduleDelivery::class)->handle($ator, $os->id, $dia, '10:00', $v));

    expect($marcar($tecnico, $versao))->toThrow(AuthorizationException::class)
        ->and($marcar($outra, $versao))->toThrow(AuthorizationException::class)
        ->and($marcar($atd, $versao - 1))->toThrow(StaleServiceOrderException::class);
    expect(fn () => F::em(F::LOJA_B, fn () => app(ScheduleDelivery::class)->handle($outra, $os->id, $dia, '10:00', $versao)))
        ->toThrow(ModelNotFoundException::class);

    F::em(F::LOJA_A, fn () => DB::table('service_orders')->where('id', $os->id)->update(['status' => 'cancelado']));
    expect($marcar($atd, $versao + 1))->toThrow(ValidationException::class);
});

it('o aviso traz as proximas 24 horas e as atrasadas com hora; nao traz dia sem hora, distante, encerrada nem outra loja', function () {
    $agora = CarbonImmutable::now()->startOfMinute();
    $cria = function (CarbonImmutable $quando, int $loja = F::LOJA_A): ServiceOrder {
        $os = S::criar($loja);
        entregaEm($os, $quando);

        return $os;
    };
    $perto = $cria($agora->addMinutes(50));
    $atrasada = $cria($agora->subMinutes(20));
    $longe = $cria($agora->addDays(3));
    $soDia = $cria($agora->setTimezone(DeliverySlot::FUSO)->endOfDay()->setMicroseconds(0));
    $cancelada = $cria($agora->addMinutes(30));
    $daOutra = $cria($agora->addMinutes(30), F::LOJA_B);
    F::em(F::LOJA_A, fn () => DB::table('service_orders')->where('id', $cancelada->id)->update(['status' => 'cancelado']));

    C::como(S::atendente());
    $ids = idsDoAviso();
    expect($ids)->toContain($perto->public_id)->toContain($atrasada->public_id)
        ->not->toContain($longe->public_id)->not->toContain($soDia->public_id)->not->toContain($cancelada->public_id)->not->toContain($daOutra->public_id);

    /** @var list<array<string, mixed>> $lista */
    $lista = $this->getJson('/ordens/entregas-proximas')->assertHeader('Cache-Control', 'no-store, private')->json('entregas');
    $linha = collect($lista)->firstWhere('id', $perto->public_id);
    expect(array_keys($linha))->toBe(['id', 'protocolo', 'aparelho', 'cliente', 'etapa', 'pronto', 'em', 'url'])->and($linha['pronto'])->toBeFalse();
});

it('o tecnico so recebe o aviso das OS dele e quem nao entrou nao recebe nada', function () {
    $this->getJson('/ordens/entregas-proximas')->assertUnauthorized();

    $tecnico = R::usuario([Role::Technician], F::LOJA_A, mfa: false);
    $dele = S::criar();
    $alheia = S::criar();
    foreach ([$dele, $alheia] as $os) {
        entregaEm($os, CarbonImmutable::now()->startOfMinute()->addMinutes(40));
    }
    S::atribuir($dele, $tecnico);
    C::como($tecnico);
    expect(idsDoAviso())->toContain($dele->public_id)->not->toContain($alheia->public_id);
});

it('a consulta do aviso so le a sessao: nao consome mensagem, nao renova a sessao nem manda cookie', function () {
    config(['session.driver' => 'database']);
    app('session')->forgetDrivers();
    $atd = S::atendente();
    $sessao = app('session')->driver();
    $sessao->setId($id = Str::random(40));
    $sessao->start();
    $sessao->put(Auth::guard('web')->getName(), $atd->id);
    $sessao->put(SetStoreContext::SESSION_KEY, $atd->store_id);
    $sessao->put('password_hash_web', $atd->password);
    $sessao->flash('status', 'Cliente atualizado.');
    $sessao->save();
    $antes = now()->subMinutes(30)->getTimestamp();
    DB::table('sessions')->where('id', $id)->update(['last_activity' => $antes]);
    $linha = fn () => (array) DB::table('sessions')->where('id', $id)->first(['payload', 'last_activity']);
    $original = $linha();
    app('auth')->forgetGuards();

    $cookie = (string) config('session.cookie');
    $resposta = $this->withCookie($cookie, $id)->get('/ordens/entregas-proximas', ['Accept' => 'application/json'])->assertOk();
    expect($resposta->headers->getCookies())->toBe([])->and($linha())->toBe($original);

    app('auth')->forgetGuards();
    $this->withCookie($cookie, $id)->get('/ordens')->assertOk()->assertSee('Cliente atualizado.');
    expect($linha()['last_activity'])->toBeGreaterThan($antes);
});

it('o limite de acessos do aviso nao gasta o das outras rotas', function () {
    C::como(S::atendente());
    foreach (range(1, 8) as $vez) {
        $this->getJson('/ordens/entregas-proximas')->assertOk();
    }
    expect($this->post('/painel/lembrete-fechamento')->headers->get('X-RateLimit-Remaining'))->toBe('29');
});

it('a faixa esta nas telas de quem ve ordens e a opcao de som fica na tela de ordens', function () {
    C::como(S::atendente());
    $this->get('/painel')->assertOk()->assertSee('data-aviso-entrega', false);
    $this->get('/ordens')->assertOk()->assertSee('data-som-entrega', false)->assertSee('Avisar das entregas com som');
});

it('no quadro, a entrega a menos de 60 minutos sobe para o topo da coluna', function () {
    $tecnico = R::usuario([Role::Technician], F::LOJA_A, mfa: false);
    $antiga = S::criar();
    $urgente = S::criar();
    foreach ([$antiga, $urgente] as $os) {
        S::atribuir($os, $tecnico);
    }
    $agora = CarbonImmutable::now()->startOfMinute();
    entregaEm($antiga, $agora->addMinutes(90));
    F::em(F::LOJA_A, fn () => DB::table('service_orders')->where('id', $urgente->id)->update(['expected_at' => $agora->addMinutes(40)->format('Y-m-d H:i:sP')]));
    $quadro = fn () => F::em(F::LOJA_A, fn () => app(BuildServiceOrderBoard::class)->handle($tecnico, $agora))['pendentes']['cards'];

    expect(array_map(fn (array $c) => $c['order']->id, $quadro()))->toBe([$urgente->id, $antiga->id])
        ->and($quadro()[0]['soon'])->toBeTrue()->and($quadro()[1]['soon'])->toBeFalse();
});

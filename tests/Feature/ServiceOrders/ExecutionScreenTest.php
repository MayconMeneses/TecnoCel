<?php

use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Actions\RecordExecutionStep;
use App\Domain\ServiceOrders\Actions\TransitionServiceOrder;
use App\Domain\ServiceOrders\AvailableTransitions;
use App\Domain\ServiceOrders\Data\TransitionRequest;
use App\Domain\ServiceOrders\Enums\ServiceOrderOutcome as O;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus as St;
use App\Domain\ServiceOrders\Enums\ServiceOrderTransition as T;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Livewire\ServiceOrders\Execution;
use App\Livewire\ServiceOrders\Show;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\TransitionFixture as X;

// Lote 2.7, G2-06 (OS-008 a OS-010, D-15, D-16): botoes de andamento na OS, motivo obrigatorio, origem e destino.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

/** OS com tecnico atribuido levada ao estado (chave de TransitionFixture::CAMINHOS, ou 'recebido'). */
function osNoEstado(User $tec, string $estado): ServiceOrder
{
    $os = X::os($tec->store_id, $tec);

    return $estado === 'recebido' ? $os : X::levar($os, $estado);
}

/** @return list<string> valores das acoes que a tela mostra ao ator */
function botoes(User $ator, ServiceOrder $os): array
{
    return F::em($os->store_id, fn () => array_map(fn (T $a) => $a->value, AvailableTransitions::among($ator, ServiceOrder::query()->findOrFail($os->id), RecordExecutionStep::ACOES)));
}

final class DesfazerTentativa extends RuntimeException {}

/** O motor aceitaria a acao agora? Tenta num savepoint e desfaz sempre. */
function motorAceita(User $ator, ServiceOrder $os, T $acao): bool
{
    return F::em($os->store_id, function () use ($ator, $os, $acao): bool {
        try {
            DB::transaction(function () use ($ator, $os, $acao): void {
                $v = ServiceOrder::query()->findOrFail($os->id)->version;
                app(TransitionServiceOrder::class)->handle($ator, $os->id, $acao, new TransitionRequest($v, 'Motivo de teste'));
                throw new DesfazerTentativa;
            });
        } catch (DesfazerTentativa) {
            return true;
        } catch (Throwable) {
            return false;
        }
    });
}

it('os botoes mostrados sao exatamente as acoes que o motor aceita, por papel e por estado', function () {
    $tec = X::tecnico();
    $atores = ['admin' => X::admin(), 'atendente' => S::atendente(), 'tecnico' => $tec];
    $divergencias = [];

    foreach (array_merge(['recebido'], array_keys(X::CAMINHOS)) as $estado) {
        $os = osNoEstado($tec, $estado);
        foreach ($atores as $nome => $ator) {
            $aceitas = array_values(array_map(fn (T $a) => $a->value, array_filter(RecordExecutionStep::ACOES, fn (T $a) => motorAceita($ator, $os, $a))));
            if (botoes($ator, $os) !== $aceitas) {
                $divergencias[] = "$estado/$nome: tela=".implode(',', botoes($ator, $os)).' motor='.implode(',', $aceitas);
            }
        }
    }

    expect($divergencias)->toBe([]);
});

it('em conserto o administrador ve faltante, novo defeito, concluir e devolver; nao ve cancelar nem voltar', function () {
    $os = osNoEstado(X::tecnico(), 'em_conserto');

    expect(botoes(X::admin(), $os))->toBe([T::MissingPart->value, T::NewDefect->value, T::CompleteService->value, T::ReturnUnrepaired->value]);
});

it('G2-06 / D-15: devolver sem conserto pela tela exige motivo; com motivo vai a pronto, nao consertado, e grava o motivo', function () {
    $admin = X::admin();
    $os = osNoEstado(X::tecnico(), 'aguardando_peca');

    F::em(F::LOJA_A, function () use ($admin, $os): void {
        $this->actingAs($admin);
        Livewire::test(Execution::class, ['orderId' => $os->id])
            ->assertSee('Devolver sem conserto')
            ->call('run', T::ReturnUnrepaired->value)->assertHasErrors(['reason']);
    });
    expect(X::recarregar($os)->status)->toBe(St::AwaitingPart);

    F::em(F::LOJA_A, function () use ($admin, $os): void {
        $this->actingAs($admin);
        Livewire::test(Execution::class, ['orderId' => $os->id])
            ->set('reason', 'Peça fora de linha')
            ->call('run', T::ReturnUnrepaired->value)
            ->assertHasNoErrors()->assertRedirect(route('ordens.show', ['order' => $os->public_id]));
    });
    $depois = X::recarregar($os);
    expect($depois->status)->toBe(St::ReadyForPickup)->and($depois->outcome)->toBe(O::NotRepaired)
        ->and(collect(X::eventos($os))->last()->reason)->toBe('Peça fora de linha');
});

it('G2-06 / D-16: voltar para conserto so aparece com desfecho consertado e exige motivo', function () {
    $admin = X::admin();
    $tec = X::tecnico();
    $pronta = osNoEstado($tec, 'pronto_consertado');
    $semConserto = osNoEstado($tec, 'pronto_sem_conserto');

    // OS-D10: depois da recusa nao ha acao que a desfaca (o cliente que muda de ideia abre nova OS).
    expect(botoes($admin, $semConserto))->toBe([])->and(botoes($admin, $pronta))->toBe([T::BackToRepair->value]);
    F::em(F::LOJA_A, function () use ($admin, $semConserto): void {
        $this->actingAs($admin);
        Livewire::test(Execution::class, ['orderId' => $semConserto->id])
            ->set('reason', 'tentativa')->call('run', T::BackToRepair->value)->assertHasErrors(['transition']);
    });
    expect(X::recarregar($semConserto)->status)->toBe(St::ReadyForPickup);

    F::em(F::LOJA_A, function () use ($admin, $pronta): void {
        $this->actingAs($admin);
        $tela = Livewire::test(Execution::class, ['orderId' => $pronta->id]);
        $tela->call('run', T::BackToRepair->value)->assertHasErrors(['reason']);
        $tela->set('reason', 'Falhou no teste final')->call('run', T::BackToRepair->value)->assertHasNoErrors();
    });
    $volta = X::recarregar($pronta);
    expect($volta->status)->toBe(St::InRepair)->and($volta->outcome)->toBeNull()->and($volta->completed_at)->toBeNull();
});

it('tecnico atribuido conclui o servico pela tela; atendente registra peca recebida no balcao', function () {
    $tec = X::tecnico();
    $atd = S::atendente();
    $emConserto = osNoEstado($tec, 'em_conserto');
    $aguardando = osNoEstado($tec, 'aguardando_peca');

    F::em(F::LOJA_A, function () use ($tec, $emConserto): void {
        $this->actingAs($tec);
        Livewire::test(Execution::class, ['orderId' => $emConserto->id])->call('run', T::CompleteService->value)->assertHasNoErrors();
    });
    F::em(F::LOJA_A, function () use ($atd, $aguardando): void {
        $this->actingAs($atd);
        Livewire::test(Execution::class, ['orderId' => $aguardando->id])->assertSee('Peça recebida')->call('run', T::PartReceived->value)->assertHasNoErrors();
    });

    expect(X::recarregar($emConserto)->status)->toBe(St::ReadyForPickup)->and(X::recarregar($emConserto)->outcome)->toBe(O::Repaired)
        ->and(X::recarregar($aguardando)->status)->toBe(St::InRepair);
});

it('cancelar pela tela so de recebido, com motivo; o tecnico nao ve o botao', function () {
    $tec = X::tecnico();
    $admin = X::admin();
    $os = osNoEstado($tec, 'recebido');
    expect(botoes($tec, $os))->toBe([])->and(botoes($admin, $os))->toBe([T::Cancel->value]);

    F::em(F::LOJA_A, function () use ($admin, $os): void {
        $this->actingAs($admin);
        Livewire::test(Execution::class, ['orderId' => $os->id])
            ->assertSee('Cancelar')->set('reason', 'Cliente desistiu')->call('run', T::Cancel->value)->assertHasNoErrors();
    });
    expect(X::recarregar($os)->status)->toBe(St::Cancelled);
});

it('OS-D12: tela aberta antes de outra pessoa mudar a OS recebe aviso e nao grava', function () {
    $admin = X::admin();
    $os = osNoEstado(X::tecnico(), 'em_conserto');

    F::em(F::LOJA_A, function () use ($admin, $os): void {
        $this->actingAs($admin);
        $tela = Livewire::test(Execution::class, ['orderId' => $os->id]);
        ServiceOrder::query()->whereKey($os->id)->update(['expected_at' => now()->addDays(3)->format('Y-m-d H:i:sP')]);
        $tela->call('run', T::CompleteService->value)->assertHasErrors(['os'])->assertSee('alterada por outra pessoa');
    });
    expect(X::recarregar($os)->status)->toBe(St::InRepair);
});

it('adulteracao: acao fora da tela, acao inexistente e propriedades travadas sao recusadas sem gravar', function () {
    $admin = X::admin();
    $os = osNoEstado(X::tecnico(), 'pronto_consertado');

    F::em(F::LOJA_A, function () use ($admin, $os): void {
        $this->actingAs($admin);
        $tela = Livewire::test(Execution::class, ['orderId' => $os->id]);
        $tela->call('run', T::RegisterDelivery->value)->assertHasErrors(['transition']);
        $tela->call('run', 'pronto')->assertHasErrors(['transition']);
        expect(fn () => $tela->set('loadedVersion', 999))->toThrow(CannotUpdateLockedPropertyException::class)
            ->and(fn () => $tela->set('orderId', 1))->toThrow(CannotUpdateLockedPropertyException::class);
    });
    expect(X::recarregar($os)->status)->toBe(St::ReadyForPickup);
});

it('OS de outra loja responde 404 no bloco de andamento', function () {
    $osB = osNoEstado(X::tecnico(F::LOJA_B), 'em_conserto');
    $admin = X::admin();

    F::em(F::LOJA_A, function () use ($admin, $osB): void {
        $this->actingAs($admin);
        Livewire::test(Execution::class, ['orderId' => $osB->id])->assertStatus(404);
    });
});

it('o detalhe da OS inclui o bloco de andamento', function () {
    $admin = X::admin();
    $os = osNoEstado(X::tecnico(), 'em_conserto');

    F::em(F::LOJA_A, function () use ($admin, $os): void {
        $this->actingAs($admin);
        Livewire::test(Show::class, ['order' => $os])->assertSee('Andamento')->assertSeeHtml('data-execution')->assertSee('Concluir serviço');
    });
});

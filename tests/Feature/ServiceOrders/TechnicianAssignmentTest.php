<?php

use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Actions\AssignTechnician;
use App\Domain\ServiceOrders\Actions\ListAssignableTechnicians;
use App\Domain\ServiceOrders\Actions\RecordDiagnosis;
use App\Domain\ServiceOrders\Actions\StartDiagnosis;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus;
use App\Domain\ServiceOrders\Enums\ServiceOrderTransition;
use App\Domain\ServiceOrders\Exceptions\StaleServiceOrderException;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Livewire\ServiceOrders\Show;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\TransitionFixture as X;

// G2-10 (OS-009, OS-D11): atribuir tecnico, iniciar e registrar diagnostico, regras de papel e de loja.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

function versaoOs(ServiceOrder $os): int
{
    return X::recarregar($os)->version;
}

function atribuir(User $ator, ServiceOrder $os, int $tecnicoId, ?string $chave = null, ?int $versao = null): ServiceOrder
{
    $versao ??= versaoOs($os); // fora do contexto: versaoOs abre a loja por conta propria

    return F::em($os->store_id, fn () => app(AssignTechnician::class)->handle($ator, $os->id, $tecnicoId, $versao, $chave));
}

it('atendente atribui um tecnico ativo da loja: grava a atribuicao, o evento e sobe a versao', function () {
    $atd = S::atendente();
    $tec = X::tecnico();
    $os = X::os();
    $antes = $os->version;

    $nova = atribuir($atd, $os, $tec->id);

    expect($nova->assigned_technician_id)->toBe($tec->id)->and($nova->version)->toBeGreaterThan($antes);
    $evento = collect(X::eventos($os))->firstWhere('type', 'assigned');
    expect($evento->action)->toBe('atribuir_tecnico')->and($evento->actor_user_id)->toBe($atd->id)
        ->and(json_decode($evento->payload, true))->toMatchArray(['technician_id' => $tec->id, 'previous_technician_id' => null]);
});

it('recusa tecnico de outra loja (indistinguivel de inexistente) e nada muda', function () {
    $tecB = X::tecnico(F::LOJA_B);
    $os = X::os();

    expect(fn () => atribuir(S::atendente(), $os, $tecB->id))->toThrow(ValidationException::class, 'Escolha um técnico ativo da sua loja.');
    expect(X::recarregar($os)->assigned_technician_id)->toBeNull();
});

it('D-94: administrador aparece na lista de tecnicos e pode ser o responsavel, mesmo sem o papel tecnico; atendente nao', function () {
    $admin = X::admin();
    $atd = S::atendente();
    $os = X::os();
    $lista = F::em(F::LOJA_A, fn () => app(ListAssignableTechnicians::class)->handle()->pluck('id')->all());

    expect($lista)->toContain($admin->id)->not->toContain($atd->id)->not->toContain(X::admin(F::LOJA_B)->id)
        ->and(atribuir($admin, $os, $admin->id)->assigned_technician_id)->toBe($admin->id);
});

it('recusa usuario que nao tem o papel tecnico, usuario inativo e id inexistente', function () {
    $os = X::os();
    $outroAtd = R::usuario([Role::Attendant], F::LOJA_A, mfa: false);
    $inativo = R::usuario([Role::Technician], F::LOJA_A, mfa: false, atributos: ['status' => 'inactive']);

    foreach ([$outroAtd->id, $inativo->id, 999999999] as $id) {
        expect(fn () => atribuir(S::atendente(), $os, $id))->toThrow(ValidationException::class);
    }
    expect(X::recarregar($os)->assigned_technician_id)->toBeNull();
});

it('quem nao tem service_order.assign (tecnico) nao atribui', function () {
    $tec = X::tecnico();
    $os = X::os(F::LOJA_A, $tec);
    $outro = X::tecnico();

    expect(fn () => atribuir($tec, $os, $outro->id))->toThrow(AuthorizationException::class);
});

it('troca de tecnico registra o anterior; o mesmo tecnico e recusado; OS entregue nao troca', function () {
    $atd = S::atendente();
    $a = X::tecnico();
    $b = X::tecnico();
    $os = atribuir($atd, X::os(), $a->id);

    $os = atribuir($atd, $os, $b->id);
    $eventos = collect(X::eventos($os))->where('type', 'assigned')->values();
    expect($os->assigned_technician_id)->toBe($b->id)
        ->and(json_decode($eventos[1]->payload, true))->toMatchArray(['technician_id' => $b->id, 'previous_technician_id' => $a->id]);
    expect(fn () => atribuir($atd, $os, $b->id))->toThrow(ValidationException::class);

    $entregue = X::levar(X::os(F::LOJA_A, $a), 'entregue');
    expect($entregue->status)->toBe(ServiceOrderStatus::Delivered);
    expect(fn () => atribuir($atd, $entregue, $b->id))->toThrow(ValidationException::class);
});

it('versao desatualizada gera 409 e a mesma chave de operacao nao repete o evento', function () {
    $atd = S::atendente();
    $tec = X::tecnico();
    $os = X::os();

    expect(fn () => atribuir($atd, $os, $tec->id, null, 999))->toThrow(StaleServiceOrderException::class);

    $chave = bin2hex(random_bytes(16));
    atribuir($atd, $os, $tec->id, $chave);
    atribuir($atd, $os, $tec->id, $chave, 999); // repeticao: devolve o resultado ja gravado
    expect(collect(X::eventos($os))->where('type', 'assigned'))->toHaveCount(1);
});

it('iniciar diagnostico exige tecnico atribuido (motor) e leva a em_diagnostico quando ha', function () {
    $adm = X::admin();
    $semTec = X::os();

    expect(fn () => F::em(F::LOJA_A, fn () => app(StartDiagnosis::class)->handle($adm, $semTec->id, $semTec->version)))
        ->toThrow(ValidationException::class, 'Atribua um técnico');

    $tec = X::tecnico();
    $comTec = X::os(F::LOJA_A, $tec);
    $nova = F::em(F::LOJA_A, fn () => app(StartDiagnosis::class)->handle($tec, $comTec->id, $comTec->version));
    expect($nova->status)->toBe(ServiceOrderStatus::InDiagnosis);

    // Tecnico que NAO e o atribuido nao inicia o diagnostico de outra OS.
    $outro = X::tecnico();
    $alheia = X::os(F::LOJA_A, $tec);
    expect(fn () => F::em(F::LOJA_A, fn () => app(StartDiagnosis::class)->handle($outro, $alheia->id, $alheia->version)))->toThrow(AuthorizationException::class);
});

/** @return array{0: User, 1: ServiceOrder} */
function emDiagnostico(): array
{
    $tec = X::tecnico();
    $os = X::agir($tec, X::os(F::LOJA_A, $tec), ServiceOrderTransition::StartDiagnosis);

    return [$tec, $os];
}

function diagnosticar(User $ator, ServiceOrder $os, string $d = 'Placa em curto', string $s = 'Trocar conector', ?string $chave = null): ServiceOrder
{
    $versao = versaoOs($os); // fora do contexto: versaoOs abre a loja por conta propria

    return F::em($os->store_id, fn () => app(RecordDiagnosis::class)->handle($ator, $os->id, $d, $s, $versao, $chave));
}

it('tecnico atribuido registra diagnostico e servico a realizar; evento sem o texto', function () {
    [$tec, $os] = emDiagnostico();

    $nova = diagnosticar($tec, $os, '  Placa em curto  ', 'Trocar conector');

    expect($nova->diagnosis)->toBe('Placa em curto')->and($nova->planned_service)->toBe('Trocar conector')
        ->and($nova->status)->toBe(ServiceOrderStatus::InDiagnosis);
    $evento = collect(X::eventos($os))->firstWhere('type', 'diagnosis_saved');
    expect($evento->actor_user_id)->toBe($tec->id)->and($evento->payload)->not->toContain('Placa');
});

it('diagnostico: texto obrigatorio, limites, estado recebido recusado, outro tecnico e atendente recusados', function () {
    [$tec, $os] = emDiagnostico();

    expect(fn () => diagnosticar($tec, $os, '   ', 'x'))->toThrow(ValidationException::class);
    expect(fn () => diagnosticar($tec, $os, 'x', ''))->toThrow(ValidationException::class);
    expect(fn () => diagnosticar($tec, $os, str_repeat('a', 2001), 'x'))->toThrow(ValidationException::class);
    expect(fn () => diagnosticar($tec, $os, 'x', str_repeat('a', 1001)))->toThrow(ValidationException::class);
    expect(fn () => diagnosticar(X::tecnico(), $os))->toThrow(AuthorizationException::class);
    expect(fn () => diagnosticar(S::atendente(), $os))->toThrow(AuthorizationException::class);

    $recebida = X::os(F::LOJA_A, $tec);
    expect(fn () => diagnosticar($tec, $recebida))->toThrow(ValidationException::class);
    $pronta = X::levar(X::os(F::LOJA_A, $tec), 'aguardando_aprovacao');
    expect(fn () => diagnosticar($tec, $pronta))->toThrow(ValidationException::class);
    expect(X::recarregar($os)->diagnosis)->toBeNull();
});

it('administrador diagnostica qualquer OS em diagnostico; versao desatualizada gera 409', function () {
    [, $os] = emDiagnostico();
    $adm = X::admin();

    expect(diagnosticar($adm, $os)->diagnosis)->toBe('Placa em curto');
    expect(fn () => F::em(F::LOJA_A, fn () => app(RecordDiagnosis::class)->handle($adm, $os->id, 'a', 'b', 1)))->toThrow(StaleServiceOrderException::class);
});

it('o banco recusa tecnico de outra loja mesmo sem passar pela Action (FK composta)', function () {
    $tecB = X::tecnico(F::LOJA_B);
    $os = X::os();

    expect(fn () => F::em(F::LOJA_A, fn () => DB::table('service_orders')->where('id', $os->id)->update(['assigned_technician_id' => $tecB->id])))
        ->toThrow(QueryException::class);
});

it('tela: atendente atribui o tecnico pelo detalhe e o tecnico inicia e salva o diagnostico', function () {
    $atd = R::usuario([Role::Attendant], F::LOJA_A, mfa: false);
    $tec = X::tecnico();
    $os = X::os();

    F::em(F::LOJA_A, function () use ($atd, $os, $tec): void {
        $this->actingAs($atd);
        Livewire::test(Show::class, ['order' => $os])
            ->assertSee('Atribua um técnico antes de iniciar o diagnóstico.')
            ->set('technicianId', (string) $tec->id)->call('assign')
            ->assertHasNoErrors()->assertSee('Técnico atribuído.')->assertSeeHtml('data-technician');
    });
    expect(X::recarregar($os)->assigned_technician_id)->toBe($tec->id);

    F::em(F::LOJA_A, function () use ($tec, $os): void {
        $this->actingAs($tec);
        Livewire::test(Show::class, ['order' => $os])
            ->assertSee('Iniciar diagnóstico')->call('startDiagnosis')->assertSee('Diagnóstico iniciado.')
            ->set('diagnosis', '')->call('saveDiagnosis')->assertHasErrors(['diagnosis'])
            ->set('diagnosis', 'Placa em curto')->set('plannedService', 'Trocar conector')->call('saveDiagnosis')
            ->assertHasNoErrors()->assertSee('Diagnóstico salvo.');
    });
    $gravada = X::recarregar($os);
    expect($gravada->diagnosis)->toBe('Placa em curto')->and($gravada->planned_service)->toBe('Trocar conector');
});

it('tela: duas abas, a segunda com versao antiga recebe aviso de 409 sem gravar', function () {
    $atd = R::usuario([Role::Attendant], F::LOJA_A, mfa: false);
    $a = X::tecnico();
    $b = X::tecnico();
    $os = X::os();

    $abaVelha = F::em(F::LOJA_A, function () use ($atd, $os) {
        $this->actingAs($atd);

        return Livewire::test(Show::class, ['order' => $os]);
    });
    atribuir($atd, $os, $a->id);
    F::em(F::LOJA_A, function () use ($abaVelha, $b): void {
        $abaVelha->set('technicianId', (string) $b->id)->call('assign')->assertSee('foi alterada por outra pessoa');
    });
    expect(X::recarregar($os)->assigned_technician_id)->toBe($a->id);
});

it('propriedades travadas nao aceitam adulteracao (orderId, loadedVersion, requestKey)', function () {
    $atd = R::usuario([Role::Attendant], F::LOJA_A, mfa: false);
    $os = X::os();

    F::em(F::LOJA_A, function () use ($atd, $os): void {
        $this->actingAs($atd);
        foreach (['orderId' => 1, 'loadedVersion' => 1, 'requestKey' => 'abc'] as $campo => $valor) {
            expect(fn () => Livewire::test(Show::class, ['order' => $os])->set($campo, $valor))->toThrow(CannotUpdateLockedPropertyException::class);
        }
    });
});

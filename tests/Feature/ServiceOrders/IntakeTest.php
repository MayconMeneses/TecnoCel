<?php

use App\Domain\Identity\Enums\Role;
use App\Domain\ServiceOrders\Actions\OpenServiceOrder;
use App\Domain\ServiceOrders\Enums\LockAccessStatus;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus;
use App\Domain\ServiceOrders\Imei;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;

// OS-002, OS-003, OS-004 (recebimento), OS-M01, DB-004: abertura da OS pela Action real, no PostgreSQL de teste.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

it('abre a OS com os campos obrigatorios: status recebido, protocolo da loja, sem IMEI', function () {
    $cliente = C::criar(F::LOJA_A, 'Cliente Obrigatorios');
    $os = S::criar(F::LOJA_A, ['brand' => 'Motorola', 'model' => 'G54', 'defect' => 'Tela quebrada'], $cliente);

    $gravada = F::em(F::LOJA_A, fn () => ServiceOrder::query()->findOrFail($os->id));
    expect($gravada->status)->toBe(ServiceOrderStatus::Received)
        ->and($gravada->customer_id)->toBe($cliente->id)
        ->and($gravada->device_brand)->toBe('Motorola')
        ->and($gravada->device_model)->toBe('G54')
        ->and($gravada->reported_defect)->toBe('Tela quebrada')
        ->and($gravada->device_imei)->toBeNull()
        ->and($gravada->lock_access_status)->toBe(LockAccessStatus::NotInformed)
        ->and($gravada->number)->toBeGreaterThanOrEqual(1)
        ->and($gravada->protocol())->toMatch('#^\d{3,}/\d{2}$#')
        ->and($gravada->received_at)->not->toBeNull();
    $linha = F::em(F::LOJA_A, fn () => DB::table('service_orders')->where('id', $os->id)->first());
    expect($linha->kind)->toBe('standard')->and($linha->outcome)->toBeNull()->and((int) $linha->version)->toBe(1);
});

it('abre a OS com todos os campos opcionais, IMEI valido com espacos e prazo previsto', function () {
    $dia = now('America/Fortaleza')->addDays(3)->format('Y-m-d');
    $os = S::criar(F::LOJA_A, [
        'imei' => '4901 5420-3237 518', 'color' => 'Azul', 'physical' => "Tela trincada\nRiscos na tampa",
        'accessories' => 'Carregador e capa', 'lock' => 'informed_by_customer', 'date' => $dia,
    ]);

    $gravada = F::em(F::LOJA_A, fn () => ServiceOrder::query()->findOrFail($os->id));
    expect($gravada->device_imei)->toBe(S::IMEI_VALIDO)
        ->and($gravada->device_color)->toBe('Azul')
        ->and($gravada->physical_condition)->toBe("Tela trincada\nRiscos na tampa")
        ->and($gravada->accessories)->toBe('Carregador e capa')
        ->and($gravada->lock_access_status)->toBe(LockAccessStatus::InformedByCustomer)
        ->and($gravada->expected_at->timezone('America/Fortaleza')->format('Y-m-d H:i:s'))->toBe($dia.' 23:59:59');
});

it('IMEI invalido e recusado: digito verificador, tamanho e letras', function () {
    $invalidos = ['490154203237519', '49015420323751', '4901542032375180', 'ABCDEFGHIJKLMNO', '000000000000001'];
    foreach ($invalidos as $imei) {
        expect(fn () => S::dados(['imei' => $imei]))->toThrow(ValidationException::class);
    }
    try {
        S::dados(['imei' => '490154203237519']);
    } catch (ValidationException $e) {
        expect(array_keys($e->errors()))->toBe(['imei']);
    }
});

it('IMEI ausente ou so com espacos e aceito e fica nulo', function () {
    foreach (['', '   '] as $vazio) {
        expect(S::dados(['imei' => $vazio])->imei)->toBeNull();
    }
});

it('Luhn: o validador aceita IMEIs conhecidos e recusa alteracao de um digito', function () {
    expect(Imei::normalize(S::IMEI_VALIDO))->toBe(S::IMEI_VALIDO)
        ->and(Imei::normalize('356938035643809'))->toBe('356938035643809')
        ->and(Imei::normalize('356938035643808'))->toBeNull()
        ->and(Imei::normalize(''))->toBeNull();
});

it('campos obrigatorios ausentes e textos longos demais sao recusados com a chave do campo', function () {
    try {
        S::dados(['brand' => ' ', 'model' => '', 'defect' => 'ab', 'color' => str_repeat('c', 41), 'physical' => str_repeat('p', 1001), 'accessories' => str_repeat('a', 501), 'lock' => 'senha_1234']);
        $erros = [];
    } catch (ValidationException $e) {
        $erros = array_keys($e->errors());
    }
    expect($erros)->toEqualCanonicalizing(['brand', 'model', 'reportedDefect', 'color', 'physicalCondition', 'accessories', 'lockStatus']);
});

it('prazo previsto no passado, malformado ou muito distante e recusado; hoje e aceito', function () {
    foreach ([now('America/Fortaleza')->subDay()->format('Y-m-d'), '31/12/2030', '2026-02-30', now('America/Fortaleza')->addYears(3)->format('Y-m-d')] as $data) {
        expect(fn () => S::dados(['date' => $data]))->toThrow(ValidationException::class);
    }
    expect(S::dados(['date' => now('America/Fortaleza')->format('Y-m-d')])->expectedAt)->not->toBeNull();
});

it('texto livre perde caracteres de controle (NUL derrubaria o INSERT) e normaliza quebras de linha', function () {
    $os = S::criar(F::LOJA_A, ['brand' => "Ap\x00ple", 'defect' => "linha1\r\nlinha2\x07"]);

    $g = F::em(F::LOJA_A, fn () => ServiceOrder::query()->findOrFail($os->id));
    expect($g->device_brand)->toBe('Apple')->and($g->reported_defect)->toBe("linha1\nlinha2");
});

it('duplo clique: a mesma chave de criacao devolve a mesma OS e nao consome protocolo', function () {
    $ator = S::atendente();
    $cliente = C::criar(F::LOJA_A);
    $chave = bin2hex(random_bytes(16));
    $abrir = fn () => F::em(F::LOJA_A, fn () => app(OpenServiceOrder::class)->handle($ator, $cliente->id, S::dados(), $chave));

    $primeira = $abrir();
    $segunda = $abrir();
    $seguinte = S::criar(F::LOJA_A, [], $cliente, $ator);

    expect($segunda->id)->toBe($primeira->id)->and($seguinte->number)->toBe($primeira->number + 1);
    expect(F::em(F::LOJA_A, fn () => ServiceOrder::query()->where('creation_key', $chave)->count()))->toBe(1);
});

it('chave de criacao malformada e recusada', function () {
    $ator = S::atendente();
    $cliente = C::criar(F::LOJA_A);

    F::em(F::LOJA_A, function () use ($ator, $cliente): void {
        expect(fn () => app(OpenServiceOrder::class)->handle($ator, $cliente->id, S::dados(), 'curta'))->toThrow(ValidationException::class);
    });
});

it('protocolos da mesma loja sao sequenciais e unicos; cada loja tem a propria sequencia', function () {
    $ator = S::atendente();
    $a1 = S::criar(F::LOJA_A, [], null, $ator);
    $a2 = S::criar(F::LOJA_A, [], null, $ator);
    $b1 = S::criar(F::LOJA_B);
    $b2 = S::criar(F::LOJA_B);

    expect($a2->number)->toBe($a1->number + 1)->and($b2->number)->toBe($b1->number + 1);
});

it('cliente anonimizado nao recebe OS nova', function () {
    $cliente = C::criar(F::LOJA_A);
    F::em(F::LOJA_A, fn () => DB::table('customers')->where('id', $cliente->id)->update(['anonymized_at' => now()]));

    expect(fn () => S::criar(F::LOJA_A, [], $cliente))->toThrow(ValidationException::class);
});

it('tecnico nao abre OS (service_order.create) e nada e gravado', function () {
    $tecnico = R::usuario([Role::Technician], F::LOJA_A, mfa: false);
    $cliente = C::criar(F::LOJA_A);
    $antes = F::em(F::LOJA_A, fn () => ServiceOrder::query()->count());

    expect(fn () => S::criar(F::LOJA_A, [], $cliente, $tecnico))->toThrow(AuthorizationException::class);
    expect(F::em(F::LOJA_A, fn () => ServiceOrder::query()->count()))->toBe($antes);
});

it('fuso: a data de entrada gravada em UTC e exibida em America/Fortaleza no detalhe', function () {
    $ator = S::atendente();
    $os = S::criar(F::LOJA_A, [], null, $ator);
    F::em(F::LOJA_A, fn () => DB::table('service_orders')->where('id', $os->id)->update(['received_at' => '2026-11-15 02:30:00+00', 'expected_at' => null]));

    C::como($ator);
    $html = $this->get('/ordens/'.$os->public_id)->assertOk()->getContent();
    expect($html)->toContain('14/11/2026 23:30')->not->toContain('15/11/2026 02:30');
    $utc = F::em(F::LOJA_A, fn () => ServiceOrder::query()->findOrFail($os->id)->received_at);
    expect($utc->utc()->format('Y-m-d H:i'))->toBe('2026-11-15 02:30');
});

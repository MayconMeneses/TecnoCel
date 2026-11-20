<?php

use App\Domain\Identity\Models\User;
use App\Domain\Identity\RecentPasswordRequiredException;
use App\Domain\Quotes\Actions\RefuseQuote;
use App\Domain\ServiceOrders\Actions\DeliverServiceOrder;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\Settings\Actions\UpdateWarrantyTerms;
use App\Domain\Stores\PlatformConnection;
use App\Domain\Warranty\Data\WarrantyTerm;
use App\Domain\Warranty\Models\Warranty;
use App\Domain\Warranty\WarrantyTermCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\FinanceFixture as M;
use Tests\Support\PlatformFixture;
use Tests\Support\QuoteFixture as Q;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\TransitionFixture as X;

// Lote 3.4 (OS-016 a OS-019, G3-09): termo de garantia na entrega, datas separadas e prazo legal so com parametro do
// parecer juridico. Os parametros legais sao da plataforma (sem loja): os testes que os inserem usam um ano sorteado
// bem no futuro, para nao mudar o "pendente de definicao" que os outros testes veem em 2026.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

afterEach(fn () => $this->travelBack());

function termosDaLoja(User $admin, string $dias, string $texto): void
{
    F::em($admin->store_id, fn () => app(UpdateWarrantyTerms::class)->handle($admin, $dias, $texto));
}

function prazo(ServiceOrder $os): ?WarrantyTerm
{
    return F::em($os->store_id, fn () => WarrantyTermCalculator::for(ServiceOrder::query()->findOrFail($os->id)));
}

function garantiaDa(ServiceOrder $os): ?Warranty
{
    return F::em($os->store_id, fn () => Warranty::query()->where('service_order_id', $os->id)->first());
}

it('a entrega de OS consertada registra o termo da loja do dia; mudar o termo depois nao altera a OS ja entregue', function () {
    $admin = X::admin();
    termosDaLoja($admin, '30', 'Termo A: garantia contratual de 30 dias.');
    $primeira = M::entregue($admin);
    $g1 = garantiaDa($primeira);

    termosDaLoja($admin, '60', 'Termo B: garantia contratual de 60 dias.');
    $segunda = M::entregue($admin);
    $g2 = garantiaDa($segunda);

    expect($g1->contractual_extra_days)->toBe(30)->and($g1->terms_text)->toBe('Termo A: garantia contratual de 30 dias.')
        ->and($g2->contractual_extra_days)->toBe(60)->and($g2->terms_version)->toBe($g1->terms_version + 1)
        ->and(garantiaDa($primeira)->contractual_extra_days)->toBe(30);
});

it('entrega sem conserto (recusa) nao gera garantia (D-02)', function () {
    $admin = X::admin();
    $os = Q::osEmDiagnostico();
    $v = Q::enviar($admin, Q::rascunho($admin, $os));
    $versao = Q::versaoDaOs($v);
    F::em(F::LOJA_A, fn () => app(RefuseQuote::class)->handle($admin, $v->id, $versao));
    $os = X::recarregar($os);
    F::em(F::LOJA_A, fn () => app(DeliverServiceOrder::class)->handle($admin, $os->id, 'Maria', $os->version));

    expect(garantiaDa($os))->toBeNull()->and(prazo($os))->toBeNull();
});

it('G3-09 / OS-018: conclusao, disponibilizacao e retirada separadas; sem parametro juridico o prazo fica pendente', function () {
    // D-43 vale desde 2000-01-01: uma entrega anterior a qualquer parametro continua mostrando o prazo pendente.
    $this->travelTo(CarbonImmutable::parse('1999-12-20 10:00', 'America/Fortaleza'));
    $admin = X::admin();
    $os = M::entregue($admin);
    $linha = X::recarregar($os);
    $t = prazo($os);

    expect($t->state)->toBe('pending_definition')->and($t->legalDays)->toBeNull()->and($t->legalEndsOn)->toBeNull()->and($t->contractualEndsOn)->toBeNull()
        ->and($t->completedAt)->not->toBeNull()->and($t->availableAt)->not->toBeNull()->and($t->deliveredAt)->not->toBeNull()
        ->and($t->deliveredAt->equalTo($linha->delivered_at))->toBeTrue();
});

it('com parametro juridico vigente, o prazo legal conta do marco definido e a contratual se soma (dias corridos em Fortaleza)', function () {
    if (! PlatformFixture::donoDisponivel()) {
        $this->markTestSkipped('NOT_RUN: credencial do dono ausente neste ambiente (rode no servico platform).');
    }
    $ano = (int) (getenv('PERIODO_ANO_FIXO') ?: random_int(2200, 2900));
    // Vigencia no proprio dia da retirada: e a mais recente ate ela, mesmo que outra execucao tenha usado o mesmo ano
    // (nesse caso a linha identica ja existe e o insert e ignorado).
    PlatformConnection::get()->table('warranty_legal_parameters')->insertOrIgnore(['effective_from' => "$ano-06-15", 'legal_days' => 90, 'start_basis' => 'pickup', 'legal_review_ref' => 'Parecer de teste']);
    $admin = X::admin();
    termosDaLoja($admin, '15', '');

    $this->travelTo(CarbonImmutable::parse("$ano-06-15 23:30", 'America/Fortaleza'));
    $os = M::entregue($admin);
    $t = prazo($os);

    expect($t->state)->toBe('defined')->and($t->legalDays)->toBe(90)->and($t->legalBasis)->toBe('pickup')
        ->and($t->legalStart->toDateString())->toBe("$ano-06-15")
        ->and($t->legalEndsOn->toDateString())->toBe(CarbonImmutable::parse("$ano-06-15")->addDays(90)->toDateString())
        ->and($t->contractualEndsOn->toDateString())->toBe(CarbonImmutable::parse("$ano-06-15")->addDays(105)->toDateString())
        ->and($t->items)->toHaveCount(2)->and($t->items[0]['extraDays'])->toBe(15);
});

it('OS-019: a garantia contratual nao reduz a legal; valores fora de 0 a 3650 e texto longo sao recusados', function () {
    $admin = X::admin();

    foreach (['-1', '3651', 'abc', '1,5'] as $dias) {
        expect(fn () => termosDaLoja($admin, $dias, ''))->toThrow(ValidationException::class);
    }
    expect(fn () => termosDaLoja($admin, '10', str_repeat('a', 8001)))->toThrow(ValidationException::class, '8000');
});

it('so o administrador com senha recente altera a garantia da loja; a mudanca vai para security_events sem o texto', function () {
    $admin = X::admin();

    expect(fn () => termosDaLoja(S::atendente(), '10', ''))->toThrow(AuthorizationException::class);
    R::senhaVencida();
    expect(fn () => termosDaLoja($admin, '10', ''))->toThrow(RecentPasswordRequiredException::class);
    R::senhaRecente();
    termosDaLoja($admin, '45', 'Texto secreto do termo');

    $evento = collect(PlatformFixture::eventosDaLoja(F::LOJA_A))->where('type', 'store_warranty_terms_changed')->last();
    $ctx = json_decode($evento->context, true);
    expect($ctx['new_days'])->toBe(45)->and((int) $evento->user_id)->toBe($admin->id)->and($evento->context)->not->toContain('Texto secreto');
});

it('tela: tecnico ve a garantia da OS entregue sem itens nem valores; administrador ve os itens; a tela da loja tem o formulario', function () {
    $admin = X::admin();
    $os = M::entregue($admin);
    $tecId = $os->assigned_technician_id;
    $tec = F::em(F::LOJA_A, fn () => User::query()->findOrFail($tecId));
    $url = '/ordens/'.$os->public_id;

    C::como($tec);
    $html = $this->get($url)->assertOk()->getContent();
    expect($html)->toContain('Garantia')->toContain('90 dias a partir de')->toContain('Retirada pelo cliente')   // D-43
        ->not->toContain('Cobertura por item')->not->toContain('Troca de tela')->not->toContain('R$');
    C::como($admin);
    expect($this->get($url)->assertOk()->getContent())->toContain('Cobertura por item')->toContain('Troca de tela');
    expect($this->get(route('loja.dados'))->assertOk()->getContent())->toContain('Garantia da loja')->toContain('Garantia contratual adicional');
});

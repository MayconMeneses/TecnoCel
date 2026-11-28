<?php

use App\Domain\Customers\Models\Customer;
use App\Domain\Identity\Models\User;
use App\Domain\Quotes\Data\CounterQuoteData;
use App\Domain\Quotes\Enums\QuoteStatus;
use App\Domain\Quotes\Models\QuoteVersion;
use App\Domain\ServiceOrders\Actions\OpenServiceOrderAtCounter;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus as St;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\FinanceFixture as M;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\TransitionFixture as X;

// D-39: abrir a OS no balcao com o orcamento junto (mao de obra e peca com o valor cobrado). Tudo numa transacao,
// pelas Actions e pelo motor de transicoes; administrador e atendente podem; o tecnico nao abre OS.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

/** @param  array{laborDesc?: string, laborPrice?: string, partDesc?: string, partPrice?: string, approved?: bool, approver?: string, part?: string}  $o */
function orcamentoBalcao(int $tecnicoId, array $o = []): CounterQuoteData
{
    return CounterQuoteData::fromInput(
        (string) $tecnicoId, $o['laborDesc'] ?? 'Troca de tela', $o['laborPrice'] ?? '80,00',
        $o['partDesc'] ?? 'Tela original', $o['partPrice'] ?? '220,00',
        $o['approved'] ?? false, $o['approver'] ?? 'Maria Cliente', $o['part'] ?? 'available',
    );
}

function abrirNoBalcao(User $ator, Customer $cliente, ?CounterQuoteData $q, ?string $chave = null): ServiceOrder
{
    return F::em(F::LOJA_A, fn () => app(OpenServiceOrderAtCounter::class)->handle($ator, $cliente->id, S::dados(), $chave ?? bin2hex(random_bytes(16)), $q));
}

it('atendente abre a OS com orcamento e aprovacao no balcao: OS em conserto, versao aprovada presencial, eventos na ordem', function () {
    $atd = S::atendente();
    $tec = X::tecnico();
    $os = abrirNoBalcao($atd, C::criar(F::LOJA_A), orcamentoBalcao($tec->id, ['approved' => true]));

    expect($os->status)->toBe(St::InRepair)->and($os->assigned_technician_id)->toBe($tec->id);
    $versao = F::em(F::LOJA_A, fn () => QuoteVersion::query()->where('service_order_id', $os->id)->sole());
    expect($versao->status)->toBe(QuoteStatus::Approved)
        ->and($versao->decision_channel)->toBe('in_person')
        ->and($versao->approved_by_name)->toBe('Maria Cliente')
        ->and($versao->decided_by_user_id)->toBe($atd->id)
        ->and($versao->total_amount->cents())->toBe(30000);
    $itens = F::em(F::LOJA_A, fn () => DB::table('service_order_quote_items')->where('quote_version_id', $versao->id)->orderBy('position')->get());
    expect($itens->pluck('kind')->all())->toBe(['service', 'part'])->and($itens->pluck('description')->all())->toBe(['Troca de tela', 'Tela original']);
    $acoes = collect(X::eventos($os))->pluck('action')->filter()->values()->all();
    expect($acoes)->toContain('iniciar_diagnostico', 'enviar_orcamento', 'aprovar_peca_disponivel');
});

it('sem aprovacao na hora o orcamento fica aguardando o cliente, e pagamento so depois de aprovado (D-22)', function () {
    $adm = X::admin();
    $os = abrirNoBalcao($adm, C::criar(F::LOJA_A), orcamentoBalcao(X::tecnico()->id, ['partDesc' => '', 'partPrice' => '']));

    expect($os->status)->toBe(St::AwaitingApproval);
    expect(fn () => M::pagar($adm, $os, '10,00'))->toThrow(ValidationException::class);
});

it('peca a obter leva a OS para aguardando peca; sem orcamento a abertura segue como antes', function () {
    $atd = S::atendente();
    $comPeca = abrirNoBalcao($atd, C::criar(F::LOJA_A), orcamentoBalcao(X::tecnico()->id, ['approved' => true, 'part' => 'to_obtain']));
    $simples = abrirNoBalcao($atd, C::criar(F::LOJA_A), null);

    expect($comPeca->status)->toBe(St::AwaitingPart)
        ->and($simples->status)->toBe(St::Received)
        ->and(F::em(F::LOJA_A, fn () => QuoteVersion::query()->where('service_order_id', $simples->id)->count()))->toBe(0);
});

it('o mesmo envio repetido (duplo clique) devolve a mesma OS, sem segundo orcamento', function () {
    $atd = S::atendente();
    $cliente = C::criar(F::LOJA_A);
    $q = orcamentoBalcao(X::tecnico()->id, ['approved' => true]);
    $chave = bin2hex(random_bytes(16));

    $a = abrirNoBalcao($atd, $cliente, $q, $chave);
    $b = abrirNoBalcao($atd, $cliente, $q, $chave);

    expect($b->id)->toBe($a->id)
        ->and(F::em(F::LOJA_A, fn () => QuoteVersion::query()->where('service_order_id', $a->id)->count()))->toBe(1);
});

it('falha no meio desfaz tudo: tecnico de outra loja nao deixa OS nem orcamento para tras', function () {
    $atd = S::atendente();
    $cliente = C::criar(F::LOJA_A);
    $antes = F::em(F::LOJA_A, fn () => ServiceOrder::query()->count());

    expect(fn () => abrirNoBalcao($atd, $cliente, orcamentoBalcao(X::tecnico(F::LOJA_B)->id)))->toThrow(ValidationException::class, 'técnico ativo');
    expect(F::em(F::LOJA_A, fn () => ServiceOrder::query()->count()))->toBe($antes);
});

it('tecnico nao abre OS no balcao', function () {
    $tec = X::tecnico();
    expect(fn () => abrirNoBalcao($tec, C::criar(F::LOJA_A), orcamentoBalcao($tec->id)))->toThrow(AuthorizationException::class);
});

it('validacao: sem valor nenhum, sem tecnico, preco invalido da peca no campo certo e aprovacao sem nome', function () {
    $erros = function (array $o, int $tec = 1): array {
        try {
            orcamentoBalcao($tec, $o);
        } catch (ValidationException $e) {
            return array_keys($e->errors());
        }

        return [];
    };

    expect($erros(['laborPrice' => '', 'partDesc' => '', 'partPrice' => '']))->toContain('quote.items')
        ->and($erros([], 0))->toContain('quote.technicianId')
        ->and($erros(['laborPrice' => '', 'partPrice' => 'abc']))->toBe(['items.1.unitPrice'])
        ->and($erros(['approved' => true, 'approver' => ' ']))->toContain('quote.approvedByName');
});

it('D-66: o valor da peca e opcional; sem valor a peca entra por R$ 0,00 e o total e so a mao de obra', function () {
    $adm = X::admin();
    $os = abrirNoBalcao($adm, C::criar(F::LOJA_A), orcamentoBalcao(X::tecnico()->id, ['laborDesc' => 'Troca de tela', 'laborPrice' => '180', 'partDesc' => 'Incell', 'partPrice' => '']));
    $versao = F::em(F::LOJA_A, fn () => QuoteVersion::query()->where('service_order_id', $os->id)->with('items')->firstOrFail());

    expect($versao->total_amount->format())->toBe('R$ 180,00')
        ->and($versao->items->pluck('description')->all())->toBe(['Troca de tela', 'Incell'])
        ->and($versao->items[1]->unit_price->format())->toBe('R$ 0,00');

    // Sem mao de obra, a peca precisa do valor; so a descricao da peca nao basta.
    expect(fn () => orcamentoBalcao(1, ['laborPrice' => '', 'partDesc' => 'Incell', 'partPrice' => '']))
        ->toThrow(ValidationException::class, 'Informe o valor da mão de obra ou o valor da peça.');
});

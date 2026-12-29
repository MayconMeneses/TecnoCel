<?php

use App\Domain\Identity\Models\User;
use App\Domain\Printing\Actions\PrintOrderTicket;
use App\Domain\Printing\Actions\SaveDevice;
use App\Domain\Printing\EscPos\Ticket;
use App\Domain\Printing\Models\PrintDevice;
use App\Domain\Printing\Models\PrintJob;
use App\Domain\Printing\OrderTicket;
use App\Domain\Quotes\Data\CounterQuoteData;
use App\Domain\ServiceOrders\Actions\OpenServiceOrderAtCounter;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\ServiceOrders\Models\ServiceOrderTrackingLink;
use App\Domain\ServiceOrders\Tracking\TrackingToken;
use App\Livewire\Finance\Cart;
use App\Livewire\ServiceOrders\IntakeReceipt;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\FinanceFixture as M;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\StockFixture as K;
use Tests\Support\TransitionFixture as X;
use Tests\Support\WarrantyFixture as W;

// D-114: cupom de 58 mm da ordem de servico, impresso so depois de a OS estar gravada, e comprovante da venda sem nota.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
    F::em(F::LOJA_A, function (): void {
        PrintJob::query()->where('status', 'pending')->update(['status' => 'expired']);
        PrintDevice::query()->update(['archived_at' => now()]);
    });
});

// A loja de teste e a mesma nas outras suites: sem isto, elas passariam a ter impressora.
afterEach(fn () => F::em(F::LOJA_A, fn () => PrintDevice::query()->update(['archived_at' => now()])));

function termica(bool $ordens = true, bool $vendas = true): PrintDevice
{
    $admin = X::admin();

    return F::em(F::LOJA_A, fn () => app(SaveDevice::class)->handle($admin, null, 'Balcão '.uniqid(), 'serial', 'plain', false, true, $ordens, $vendas));
}

/** @param array<string, string> $dados */
function abrirComCupom(User $ator, ?CounterQuoteData $q = null, ?string $chave = null, array $dados = [], string $senha = ''): ServiceOrder
{
    $cliente = C::criar(F::LOJA_A, 'Carlos Modelo', '(85) 98888-7777');

    return F::em(F::LOJA_A, fn () => app(OpenServiceOrderAtCounter::class)->handle($ator, $cliente->id, S::dados($dados), $chave ?? bin2hex(random_bytes(16)), $q, $senha));
}

function orcado(bool $aprovado): CounterQuoteData
{
    return CounterQuoteData::fromInput((string) X::tecnico()->id, 'Troca de tela', '80,00', 'Tela', '200,00', $aprovado, 'Carlos Modelo', 'available');
}

function cuponsDaOs(ServiceOrder $os): int
{
    return F::em(F::LOJA_A, fn () => PrintJob::query()->where('service_order_id', $os->id)->count());
}

function textoDoCupom(ServiceOrder $os, bool $via2 = false): string
{
    return F::em(F::LOJA_A, fn () => OrderTicket::build(ServiceOrder::query()->with('customer')->findOrFail($os->id), new Ticket, $via2));
}

it('abrir a OS poe um cupom na fila, com o link do cliente; abrir de novo com a mesma chave nao repete', function () {
    termica();
    $atd = S::atendente();
    $chave = bin2hex(random_bytes(16));
    $cliente = C::criar(F::LOJA_A, 'Cliente Unico', '(85) 98888-7777');
    $abrir = fn () => F::em(F::LOJA_A, fn () => app(OpenServiceOrderAtCounter::class)->handle($atd, $cliente->id, S::dados(), $chave, null));
    $os = $abrir();
    expect($abrir()->id)->toBe($os->id)->and(cuponsDaOs($os))->toBe(1)
        ->and(F::em(F::LOJA_A, fn () => ServiceOrderTrackingLink::query()->where('service_order_id', $os->id)->count()))->toBe(1);
});

it('sem impressora, ou com a opcao desligada, a OS abre igual e nada entra na fila', function () {
    expect(cuponsDaOs(abrirComCupom(S::atendente())))->toBe(0);
    termica(ordens: false);
    expect(cuponsDaOs(abrirComCupom(S::atendente())))->toBe(0);
});

it('se a abertura falha, nao fica cupom', function () {
    termica();
    $antes = F::em(F::LOJA_A, fn () => PrintJob::query()->count());
    expect(fn () => abrirComCupom(S::atendente(), CounterQuoteData::fromInput('999999999', 'Troca', '80,00', '', '', false, 'X', 'none')))->toThrow(Exception::class);
    expect(F::em(F::LOJA_A, fn () => PrintJob::query()->count()))->toBe($antes);
});

it('o papel traz loja em letra dupla, OS, cliente, aparelho, valor aprovado, etapas e o QR do acompanhamento', function () {
    termica();
    $os = abrirComCupom(S::atendente(), orcado(true));
    $b = textoDoCupom($os);
    expect($b)->toContain("\x1d!\x11")->toContain($os->protocol())->toContain('Carlos Modelo')->toContain('98888-7777')
        ->toContain('VALOR INICIAL          R$ 280,00')->toContain('Aprovado pelo cliente.')
        ->toContain('[x] Aprovacao do orcamento')->toContain('[>] Conserto')->toContain('[ ] Entregue')->toContain('ACOMPANHE PELO CELULAR')
        ->not->toContain('VIA');
    $link = F::em(F::LOJA_A, fn () => ServiceOrderTrackingLink::query()->where('service_order_id', $os->id)->firstOrFail());
    $url = route('acompanhar', ['token' => TrackingToken::make($link->store_id, $link->id)]);
    expect($b)->toContain(substr((new Ticket)->qr($url)->finish(), 8, 4000));
    $this->get($url)->assertOk()->assertSee($os->protocol());
});

it('sem orcamento o valor sai a definir; orcamento nao aprovado sai aguardando; a 2a via sai marcada', function () {
    termica();
    expect(textoDoCupom(abrirComCupom(S::atendente()), true))->toContain('a definir')->toContain('[>] Aparelho recebido')->toContain('2a VIA');
    expect(textoDoCupom(abrirComCupom(S::atendente(), orcado(false))))->toContain('Aguardando a sua aprovacao.')->toContain('[>] Aprovacao do orcamento');
});

it('senha do aparelho e IMEI nunca vao para o papel, e nenhuma linha passa da largura', function () {
    termica();
    $os = abrirComCupom(S::atendente(), orcado(false), null, ['imei' => S::IMEI_VALIDO, 'defect' => "Tela\x1b@ quebrada ".str_repeat('muito comprida ', 20)], '4821');
    $b = textoDoCupom($os);
    expect($b)->not->toContain('4821')->not->toContain(S::IMEI_VALIDO)->not->toContain("Tela\x1b");
    $texto = (string) preg_replace('/\x1dv0\x00.{4}.*?\n(?=\x1b|G)/s', '', $b);
    foreach (explode("\n", (string) preg_replace('/\x1d!.|\x1b[Edat].|\x1b@|\x1c\./s', '', $texto)) as $l) {
        expect(strlen($l))->toBeLessThanOrEqual(32, $l);
    }
});

it('a impressora do balcao recebe o cupom uma vez, sem abrir a gaveta', function () {
    $d = termica();
    $os = abrirComCupom(S::atendente());
    $u = X::admin();
    $this->withSession(A::sessaoDe($u))->actingAs($u);
    $bytes = (string) base64_decode($this->postJson("/impressao/postos/{$d->public_id}/proximo")->assertOk()->json('cupom.bytes'), true);
    expect($bytes)->toContain($os->protocol())->not->toContain("\x1bp\x00");
    $this->postJson("/impressao/postos/{$d->public_id}/proximo")->assertJson(['cupom' => null]);
});

it('imprimir de novo: marca 2a via, nao empilha na fila, e tecnico, outra loja e OS encerrada sao recusados', function () {
    termica();
    $os = abrirComCupom($atd = S::atendente());
    $de = fn (User $u, int $loja = F::LOJA_A) => F::em($loja, fn () => app(PrintOrderTicket::class)->again($u, $os->id));
    expect(fn () => $de($atd))->toThrow(ValidationException::class, 'já está na fila');
    F::em(F::LOJA_A, fn () => PrintJob::query()->where('service_order_id', $os->id)->update(['status' => 'printed']));
    expect($de($atd)->reprint)->toBeTrue()->and(cuponsDaOs($os))->toBe(2);
    expect(fn () => $de(X::tecnico()))->toThrow(Exception::class);
    expect(fn () => $de(X::admin(F::LOJA_B), F::LOJA_B))->toThrow(ModelNotFoundException::class);
    F::em(F::LOJA_A, fn () => PrintJob::query()->where('service_order_id', $os->id)->update(['status' => 'printed']));
    F::em(F::LOJA_A, function () use ($atd, $os): void {
        $this->actingAs($atd);
        Livewire::test(IntakeReceipt::class, ['orderId' => $os->id])->assertSee('Imprimir cupom do cliente')->call('printTicket')->assertHasNoErrors()->assertSee('Cupom na fila');
    });
});

it('venda sem nota: imprime o comprovante com pagamento uma vez, so com a impressora marcada', function () {
    $item = K::item(X::admin(), 5, preco: '35,00');
    $atd = S::atendente();
    $vender = fn () => F::em(F::LOJA_A, function () use ($item, $atd): void {
        $this->actingAs($atd);
        Livewire::test(Cart::class)->set('stockItem', $item->public_id)->call('addItem')->call('checkout')->assertHasNoErrors()->assertSee('Venda registrada');
    });
    $fila = fn () => F::em(F::LOJA_A, fn () => PrintJob::query()->where('kind', 'receipt')->where('status', 'pending')->count());
    termica(vendas: false);
    $vender();
    expect($fila())->toBe(0);
    $d = termica();
    $vender();
    expect($fila())->toBe(1);
    $u = X::admin();
    $this->withSession(A::sessaoDe($u))->actingAs($u);
    $bytes = (string) base64_decode($this->postJson("/impressao/postos/{$d->public_id}/proximo")->json('cupom.bytes'), true);
    expect($bytes)->toContain('COMPROVANTE DE VENDA')->toContain('R$ 35,00')->toContain('Pix')->toContain('NAO FISCAL');
});

it('retorno em garantia: sai um cupom, repetir a chave nao gera outro, e o papel diz que e garantia', function () {
    $original = M::entregue(X::admin());
    termica();
    $atd = S::atendente();
    $chave = bin2hex(random_bytes(16));
    $retorno = W::abrir($atd, $original, chave: $chave);
    expect(W::abrir($atd, $original, chave: $chave)->id)->toBe($retorno->id)->and(cuponsDaOs($retorno))->toBe(1)
        ->and(textoDoCupom($retorno))->toContain($retorno->protocol())->toContain('Retorno em garantia');
});

it('primeira via que se perdeu nao vira 2a via no papel do cliente', function () {
    $d = termica();
    $os = abrirComCupom($atd = S::atendente());
    F::em(F::LOJA_A, fn () => PrintJob::query()->where('service_order_id', $os->id)->update(['status' => 'failed']));
    F::em(F::LOJA_A, fn () => app(PrintOrderTicket::class)->again($atd, $os->id));
    $u = X::admin();
    $this->withSession(A::sessaoDe($u))->actingAs($u);
    $r = $this->postJson("/impressao/postos/{$d->public_id}/proximo")->assertOk();
    expect((string) base64_decode($r->json('cupom.bytes'), true))->toContain($os->protocol())->not->toContain('2a VIA');
    $this->postJson('/impressao/cupons/'.$r->json('cupom.id').'/resultado', ['ok' => true])->assertOk();
    F::em(F::LOJA_A, fn () => app(PrintOrderTicket::class)->again($atd, $os->id));
    expect((string) base64_decode($this->postJson("/impressao/postos/{$d->public_id}/proximo")->json('cupom.bytes'), true))->toContain('2a VIA');
});

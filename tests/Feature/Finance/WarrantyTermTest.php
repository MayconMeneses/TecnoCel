<?php

use App\Domain\Customers\Actions\DeleteCustomer;
use App\Domain\Finance\Actions\RecordStoreSale;
use App\Domain\Finance\Actions\VoidStoreEntry;
use App\Domain\Finance\Card\Actions\SaveCardMachine;
use App\Domain\Finance\Card\PaymentChoice;
use App\Domain\Finance\Models\StoreSale;
use App\Domain\Identity\Models\User;
use App\Domain\Settings\Actions\UpdateStoreSettings;
use App\Domain\Settings\Models\StoreSettings;
use App\Livewire\Finance\Cart;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\StockFixture as K;
use Tests\Support\TransitionFixture as X;

// D-56: venda de aparelho gera o termo de garantia em PDF (novo 1 ano, seminovo 6 meses, usado 3 meses, da data da
// compra), com o cliente do cadastro e os dados da loja. So quem registra venda baixa; outra loja e venda anulada: 404.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

function vendaDeAparelho(User $ator, string $estado, ?string $cliente = null): StoreSale
{
    return F::em($ator->store_id, fn () => app(RecordStoreSale::class)->handle($ator, 'device', '', '1', '1.200,00', '', 'pix',
        ['brand' => 'Samsung', 'model' => 'Galaxy A06', 'condition' => $estado, 'imei' => K::imei(), 'storage' => '128 GB'], '', $cliente ?? ''));
}

it('o termo usa o prazo do estado, a data da compra, o cliente e o nome da loja; o PDF sai valido', function () {
    $admin = X::admin();
    $nomeLoja = 'Loja Termo '.bin2hex(random_bytes(2));
    F::em(F::LOJA_A, fn () => app(UpdateStoreSettings::class)->handle($admin, $nomeLoja, '', '', '(85) 3333-0000', 'Rua das Flores, 10'));
    $cliente = C::criar(F::LOJA_A, 'Comprador '.bin2hex(random_bytes(3)));
    $hoje = CarbonImmutable::now('America/Fortaleza');

    foreach (['new' => ['1 ano', 12], 'refurbished' => ['6 meses', 6], 'used' => ['3 meses', 3]] as $estado => [$prazo, $meses]) {
        $venda = vendaDeAparelho($admin, $estado, $cliente->public_id);
        expect($venda->customer_id)->toBe($cliente->id);
        C::como($admin);
        $r = $this->get(route('vendas.termo', ['sale' => $venda->public_id]))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        expect(substr((string) $r->getContent(), 0, 5))->toBe('%PDF-');

        $html = F::em(F::LOJA_A, fn () => view('pdf.termo-garantia', [
            'sale' => $venda->refresh(), 'store' => StoreSettings::query()->first(), 'customer' => $venda->customer,
            'condition' => $venda->device_condition, 'boughtAt' => $hoje, 'validUntil' => $hoje->addMonthsNoOverflow($meses), 'issuedAt' => $hoje, 'logo' => null, 'watermark' => null,
        ])->render());
        expect($html)->toContain('Prazo de garantia:</strong> '.$prazo)->toContain($nomeLoja)->toContain($cliente->name)
            ->toContain($hoje->addMonthsNoOverflow($meses)->format('d/m/Y'))->toContain('sem prejuízo da garantia legal')
            ->not->toContain('<script');
    }
});

it('acesso: tecnico nao baixa; venda de outra loja, venda de acessorio e venda anulada respondem 404', function () {
    $admin = X::admin();
    $adminB = X::admin(F::LOJA_B);
    $daLojaB = vendaDeAparelho($adminB, 'used');
    $minha = vendaDeAparelho($admin, 'used');
    $acessorio = F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)->handle($admin, 'accessory', 'Capinha', '1', '30,00', '', 'pix'));

    C::como(X::tecnico());
    $this->get(route('vendas.termo', ['sale' => $minha->public_id]))->assertForbidden();
    C::como($admin);
    $this->get(route('vendas.termo', ['sale' => $daLojaB->public_id]))->assertNotFound();
    $this->get(route('vendas.termo', ['sale' => $acessorio->public_id]))->assertNotFound();
    F::em(F::LOJA_A, fn () => app(VoidStoreEntry::class)->handle($admin, StoreSale::class, $minha->id, 'Lançada errado'));
    $this->get(route('vendas.termo', ['sale' => $minha->public_id]))->assertNotFound();
});

it('tela: venda de aparelho pede o cliente; com cliente, o link do termo aparece; cliente de outra loja e recusado', function () {
    $atd = S::atendente();
    $cliente = C::criar(F::LOJA_A, 'Comprador Tela '.bin2hex(random_bytes(3)));
    $deB = C::criar(F::LOJA_B);

    F::em(F::LOJA_A, function () use ($atd, $cliente): void {
        $this->actingAs($atd);
        $tela = Livewire::test(Cart::class)->set('kind', 'device')->set('deviceBrand', 'Apple')->set('deviceModel', 'iPhone 11')
            ->set('deviceCondition', 'used')->set('unitPrice', '1.500,00')->call('addItem')->call('checkout')->assertHasErrors('customer');
        $tela->set('buyerSearch', $cliente->name)   // nome unico: o banco de teste guarda clientes de outras rodadas
            ->assertSee($cliente->name)->call('pickBuyer', $cliente->public_id)
            ->call('checkout')->assertHasNoErrors()->assertSeeHtml('aria-label="Imprimir termo de garantia"');
        expect($tela->get('termUrls')[0] ?? '')->toContain('/termo-garantia');
    });
    expect(fn () => vendaDeAparelho($atd, 'new', $deB->public_id))->toThrow(ValidationException::class, 'cadastro desta loja');
});

it('cliente com venda nao e apagado: ao excluir, fica anonimizado e o termo segue sem o nome', function () {
    $admin = X::admin();
    $cliente = C::criar(F::LOJA_A, 'Comprador Saindo '.bin2hex(random_bytes(3)));
    $venda = vendaDeAparelho($admin, 'new', $cliente->public_id);

    expect(F::em(F::LOJA_A, fn () => app(DeleteCustomer::class)->handle($admin, $cliente->id, 'Pediu a exclusão')))->toBe('anonymized');
    C::como($admin);
    $this->get(route('vendas.termo', ['sale' => $venda->public_id]))->assertOk();
});

it('D-67: o comprovante do termo mostra as parcelas e o total passado no cartao', function () {
    $admin = X::admin();
    $taxas = [1 => '4,98', 2 => '9,91', 3 => '5,09'] + array_fill(4, 9, '');
    $maq = F::em(F::LOJA_A, fn () => app(SaveCardMachine::class)->handle($admin, null, 'Termo '.bin2hex(random_bytes(3)), 'Ton', 'T2', '1,99', $taxas, true));
    $cliente = C::criar(F::LOJA_A, 'Comprador '.bin2hex(random_bytes(3)));
    $venda = F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)->handle($admin, 'device', '', '1', '100,00', '', 'credit_card',
        ['brand' => 'Samsung', 'model' => 'Galaxy A06', 'condition' => 'new', 'imei' => K::imei(), 'storage' => '128 GB'], '', $cliente->public_id, new PaymentChoice($maq->public_id, 3)));
    $hoje = CarbonImmutable::now('America/Fortaleza');

    $html = F::em(F::LOJA_A, fn () => view('pdf.termo-garantia', [
        'sale' => $venda->refresh(), 'store' => StoreSettings::query()->first(), 'customer' => $venda->customer,
        'condition' => $venda->device_condition, 'boughtAt' => $hoje, 'validUntil' => $hoje->addYear(), 'issuedAt' => $hoje, 'logo' => null, 'watermark' => null,
    ])->render());
    expect($html)->toContain('Cartão de crédito · 3x no cartão: R$ 105,37 (inclui acréscimo de R$ 5,37 pago pelo cliente)')
        ->not->toContain('taxa estimada');
    C::como($admin);
    $this->get(route('vendas.termo', ['sale' => $venda->public_id]))->assertOk()->assertHeader('Content-Type', 'application/pdf');
});

it('D-93: so o PDF do termo pode abrir num quadro do proprio sistema (impressao direta); erro e outras telas seguem bloqueados', function () {
    $admin = X::admin();
    $venda = vendaDeAparelho($admin, 'new', C::criar(F::LOJA_A, 'Comprador '.bin2hex(random_bytes(3)))->public_id);
    C::como($admin);

    $pdf = $this->get(route('vendas.termo', ['sale' => $venda->public_id]))->assertOk()->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    expect((string) $pdf->headers->get('Content-Security-Policy'))->toContain("frame-ancestors 'self'");
    foreach ([route('vendas.termo', ['sale' => (string) Str::uuid()]), route('vendas.index')] as $url) {
        $r = $this->get($url)->assertHeader('X-Frame-Options', 'DENY');
        expect((string) $r->headers->get('Content-Security-Policy'))->toContain("frame-ancestors 'none'");
    }
});

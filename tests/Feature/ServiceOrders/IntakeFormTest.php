<?php

use App\Domain\Customers\Models\Customer;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Livewire\ServiceOrders\ChooseCustomer;
use App\Livewire\ServiceOrders\Form;
use App\Livewire\ServiceOrders\Index;
use App\Livewire\ServiceOrders\Show;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;

// OS-003 (telas): abrir a partir do cliente, listar com busca, detalhe somente leitura, historico no cliente.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

it('o formulario abre a OS, redireciona ao detalhe e mostra o protocolo', function () {
    $ator = S::atendente();
    $cliente = C::criar(F::LOJA_A, 'Cliente do Formulario');

    F::em(F::LOJA_A, function () use ($ator, $cliente): void {
        $this->actingAs($ator);
        Livewire::test(Form::class, ['customer' => $cliente])
            ->set('brand', 'Xiaomi')->set('model', 'Redmi 13')->set('imei', S::IMEI_VALIDO)
            ->set('reportedDefect', 'Bateria dura pouco')->set('lockStatus', 'unlocked_by_customer')
            ->call('save')->assertHasNoErrors()->assertRedirect();
        $os = ServiceOrder::query()->where('customer_id', $cliente->id)->firstOrFail();
        expect($os->device_brand)->toBe('Xiaomi')->and($os->received_by_user_id)->toBe($ator->id);
    });
});

it('o formulario mostra o erro de IMEI invalido junto do campo e nao grava', function () {
    $ator = S::atendente();
    $cliente = C::criar(F::LOJA_A);

    F::em(F::LOJA_A, function () use ($ator, $cliente): void {
        $this->actingAs($ator);
        Livewire::test(Form::class, ['customer' => $cliente])
            ->set('brand', 'Xiaomi')->set('model', 'Redmi 13')->set('imei', '123456789012345')->set('reportedDefect', 'Nao carrega')
            ->call('save')->assertHasErrors(['imei'])->assertNoRedirect();
        expect(ServiceOrder::query()->where('customer_id', $cliente->id)->count())->toBe(0);
    });
});

it('duplo envio do formulario com a mesma chave cria uma OS so', function () {
    $ator = S::atendente();
    $cliente = C::criar(F::LOJA_A);

    F::em(F::LOJA_A, function () use ($ator, $cliente): void {
        $this->actingAs($ator);
        $form = Livewire::test(Form::class, ['customer' => $cliente])
            ->set('brand', 'LG')->set('model', 'K10')->set('reportedDefect', 'Sem audio');
        $form->call('save')->call('save');
        expect(ServiceOrder::query()->where('customer_id', $cliente->id)->count())->toBe(1);
    });
});

it('o formulario so mostra o campo da senha quando o cliente informa o desbloqueio (D-06 mudada pela D-70)', function () {
    $ator = S::atendente();
    $cliente = C::criar(F::LOJA_A);
    C::como($ator);

    $html = $this->get('/clientes/'.$cliente->public_id.'/ordens/nova')->assertOk()->getContent();
    expect($html)->not->toMatch('/type="password"|name="[^"]*(senha|password|pin|pattern|padrao)/i')
        ->not->toContain('data-campo-desbloqueio');
});

it('lista: busca por protocolo, cliente, IMEI e filtro de status', function () {
    $ator = S::atendente();
    // So letras: digitos no marcador virariam busca por telefone/IMEI (a busca extrai os digitos do texto) e o teste ficaria instavel.
    $marca = 'Marca'.strtr(bin2hex(random_bytes(3)), '0123456789', 'ghijklmnop');
    $cliente = C::criar(F::LOJA_A, 'Zelia '.$marca, '(85) 98877-6655');
    $os = S::criar(F::LOJA_A, ['brand' => $marca, 'imei' => S::IMEI_VALIDO], $cliente, $ator);
    S::criar(F::LOJA_A, ['brand' => 'Outra'.$marca], null, $ator);

    F::em(F::LOJA_A, function () use ($ator, $os, $marca): void {
        $this->actingAs($ator);
        Livewire::withQueryParams(['view' => 'lista'])->test(Index::class)->set('search', 'Zelia '.$marca)->assertSee($os->protocol())->assertDontSee('Outra'.$marca);
        Livewire::withQueryParams(['view' => 'lista'])->test(Index::class)->set('search', (string) $os->number)->assertSee($os->protocol());
        Livewire::withQueryParams(['view' => 'lista'])->test(Index::class)->set('search', substr(S::IMEI_VALIDO, 5, 8))->assertSee($os->protocol());
        Livewire::withQueryParams(['view' => 'lista'])->test(Index::class)->set('search', S::IMEI_VALIDO)->assertSee($os->protocol());
        Livewire::withQueryParams(['view' => 'lista'])->test(Index::class)->set('search', '98877')->assertSee($os->protocol());
        Livewire::withQueryParams(['view' => 'lista'])->test(Index::class)->set('search', 'Zelia '.$marca)->set('status', 'entregue')->assertDontSee($os->protocol())->assertSee('Nenhuma ordem de serviço encontrada');
        Livewire::withQueryParams(['view' => 'lista'])->test(Index::class)->set('search', 'Zelia '.$marca)->set('status', 'recebido')->assertSee($os->protocol());
        Livewire::withQueryParams(['view' => 'lista'])->test(Index::class)->set('search', 'inexistente-'.$marca)->assertSee('Nenhuma ordem de serviço encontrada');
    });
});

it('detalhe somente leitura mostra o recebimento e o historico aparece na tela do cliente', function () {
    $ator = S::atendente();
    $cliente = C::criar(F::LOJA_A, 'Cliente Historico');
    $os = S::criar(F::LOJA_A, ['brand' => 'Nokia', 'model' => '110', 'accessories' => 'Capa azul', 'physical' => 'Riscos'], $cliente, $ator);
    C::como($ator);

    $this->get('/ordens/'.$os->public_id)->assertOk()
        ->assertSee($os->protocol())->assertSee('Nokia 110')->assertSee('Capa azul')->assertSee('Riscos')->assertSee('Recebido')
        // Os dados da OS continuam sem campo editavel; o unico formulario do detalhe e o das fotos (lote 2.3).
        ->assertDontSee('wire:model="brand"', false)->assertDontSee('wire:model="model"', false)->assertDontSee('wire:model="reportedDefect"', false);
    $this->get('/clientes/'.$cliente->public_id)->assertOk()->assertSee($os->protocol())->assertSee('Nokia 110')
        ->assertSee('/clientes/'.$cliente->public_id.'/ordens/nova', false);
    $this->get('/ordens')->assertOk();
    $this->get('/ordens/nova')->assertOk()->assertSee('Abrir ordem de serviço');
});

it('cliente sem OS mostra a mensagem vazia no historico', function () {
    $ator = S::atendente();
    $cliente = C::criar(F::LOJA_A);
    C::como($ator);

    $this->get('/clientes/'.$cliente->public_id)->assertOk()->assertSee('Nenhuma ordem de serviço ainda.');
});

it('escolher cliente lista so clientes da loja e leva ao formulario', function () {
    $ator = S::atendente();
    // So letras: digito no nome tambem vira busca por telefone e pode empurrar o cliente para fora da 1a pagina.
    $cliente = C::criar(F::LOJA_A, 'Escolhivel '.strtr(bin2hex(random_bytes(3)), '0123456789', 'ghijklmnop'));
    $deB = C::criar(F::LOJA_B, 'Escondido da Loja B');

    F::em(F::LOJA_A, function () use ($ator, $cliente): void {
        $this->actingAs($ator);
        Livewire::test(ChooseCustomer::class)->set('search', $cliente->name)->assertSee($cliente->name)
            ->assertSee('/clientes/'.$cliente->public_id.'/ordens/nova', false);
        Livewire::test(ChooseCustomer::class)->set('search', 'Escondido da Loja B')->assertDontSee('Escondido da Loja B');
    });
    expect($deB)->toBeInstanceOf(Customer::class);
});

it('Show do Livewire monta a OS da propria loja', function () {
    $ator = S::atendente();
    $os = S::criar(F::LOJA_A, [], null, $ator);

    F::em(F::LOJA_A, function () use ($ator, $os): void {
        $this->actingAs($ator);
        Livewire::test(Show::class, ['order' => $os])->assertOk()->assertSee($os->protocol());
    });
});

it('pedido do dono (2026-12-01): o IMEI da OS tem a camera no modo IMEI so para celular e tablet', function () {
    $ator = S::atendente();
    $cliente = C::criar(F::LOJA_A);
    F::em(F::LOJA_A, function () use ($ator, $cliente): void {
        $this->actingAs($ator);
        $tela = Livewire::test(Form::class, ['customer' => $cliente]);
        $tela->set('deviceType', 'phone')->assertSeeHtml('data-camera-tipo="imei"')->assertSee('Ler o IMEI pela câmera');
        $tela->set('deviceType', 'tablet')->assertSeeHtml('data-camera-tipo="imei"');
        $tela->set('deviceType', 'audio')->assertDontSeeHtml('data-camera-tipo="imei"');
    });
});

<?php

use App\Domain\Customers\Models\Customer;
use App\Domain\Identity\Enums\Role;
use App\Livewire\Customers\Form;
use App\Livewire\Customers\Index;
use App\Livewire\Customers\Show;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;

// REQ-025 a REQ-028: cadastro, consulta, pesquisa, duplicidade (aviso) e minimizacao.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

it('cria cliente so com nome e telefone e normaliza o telefone', function () {
    $atendente = R::usuario([Role::Attendant], mfa: false);

    F::em(F::LOJA_A, function () use ($atendente): void {
        $this->actingAs($atendente);
        $sufixo = bin2hex(random_bytes(3));
        Livewire::test(Form::class)->set('name', "  Maria   da Silva {$sufixo} ")->set('phone', '(85) 99999-1234')->call('save')->assertHasNoErrors();
        $c = Customer::query()->where('name', "Maria da Silva {$sufixo}")->firstOrFail();
        expect($c->phone_digits)->toBe('5585999991234')->and($c->whatsapp_phone)->toBeNull()->and($c->notes)->toBeNull()
            ->and($c->created_by_user_id)->toBe($atendente->id)->and($c->store_id)->toBe(F::LOJA_A);
    });
});

it('o cadastro nao tem coluna de CPF nem senha de aparelho; o endereco e opcional (D-73)', function () {
    $colunas = collect(DB::select("select column_name from information_schema.columns where table_name = 'customers'"))->pluck('column_name')->all();

    expect($colunas)->toEqualCanonicalizing(['id', 'store_id', 'public_id', 'name', 'phone', 'phone_digits', 'whatsapp_phone', 'notes', 'address', 'created_by_user_id', 'created_at', 'updated_at', 'anonymized_at']);
});

it('valida nome, telefone, whatsapp e observacoes sem criar cliente', function () {
    $atendente = R::usuario([Role::Attendant], mfa: false);

    F::em(F::LOJA_A, function () use ($atendente): void {
        $this->actingAs($atendente);
        $antes = Customer::query()->count();
        Livewire::test(Form::class)->set('name', 'A')->set('phone', '123')->set('whatsapp', 'abc')->set('notes', str_repeat('x', 1001))->call('save')
            ->assertHasErrors(['name', 'phone', 'whatsapp', 'notes']);
        expect(Customer::query()->count())->toBe($antes);
    });
});

it('whatsapp preenchido vira E.164', function () {
    $atendente = R::usuario([Role::Attendant], mfa: false);

    F::em(F::LOJA_A, function () use ($atendente): void {
        $this->actingAs($atendente);
        Livewire::test(Form::class)->set('name', 'Joao Whats')->set('phone', '85 3222-1111')->set('whatsapp', '(85) 98888-7777')->call('save')->assertHasNoErrors();
        expect(Customer::query()->where('name', 'Joao Whats')->firstOrFail()->whatsapp_phone)->toBe('+5585988887777');
    });
});

it('edita cliente e mantem a loja', function () {
    $atendente = R::usuario([Role::Attendant], mfa: false);
    $c = C::criar(F::LOJA_A, 'Antes '.bin2hex(random_bytes(3)));

    F::em(F::LOJA_A, function () use ($atendente, $c): void {
        $this->actingAs($atendente);
        Livewire::test(Form::class, ['customer' => $c])->assertSet('name', $c->name)->set('name', 'Depois Editado')->set('notes', 'Cliente antigo')->call('save')->assertHasNoErrors();
        $novo = Customer::query()->findOrFail($c->id);
        expect($novo->name)->toBe('Depois Editado')->and($novo->notes)->toBe('Cliente antigo')->and($novo->store_id)->toBe(F::LOJA_A);
    });
});

it('pesquisa por trecho do nome e por telefone, sem caractere curinga', function () {
    $atendente = R::usuario([Role::Attendant], mfa: false);
    // So letras: digito na marca tambem vira busca por telefone e acha clientes acumulados de outras execucoes.
    $marca = 'Zq'.strtr(bin2hex(random_bytes(3)), '0123456789', 'ghijklmnop');
    // Telefone unico por execucao: o banco de teste acumula clientes entre execucoes.
    $sufixo = (string) random_int(1000, 9999);
    C::criar(F::LOJA_A, "Ana {$marca}", '(85) 91111-2222');
    C::criar(F::LOJA_A, "Bia {$marca}", "(85) 93333-{$sufixo}");

    F::em(F::LOJA_A, function () use ($atendente, $marca, $sufixo): void {
        $this->actingAs($atendente);
        $t = Livewire::test(Index::class)->set('search', $marca)->assertSee("Ana {$marca}")->assertSee("Bia {$marca}");
        $t->set('search', 'ana '.$marca)->assertSee("Ana {$marca}")->assertDontSee("Bia {$marca}");
        $t->set('search', '93333'.$sufixo)->assertSee("Bia {$marca}")->assertDontSee("Ana {$marca}");
        $t->set('search', '%')->assertDontSee("Ana {$marca}");
        $t->set('search', 'inexistente-'.$marca)->assertSee('Nenhum cliente encontrado');
    });
});

it('a lista e paginada', function () {
    $atendente = R::usuario([Role::Attendant], mfa: false);
    foreach (range(1, 16) as $i) {
        C::criar(F::LOJA_A);
    }

    F::em(F::LOJA_A, function () use ($atendente): void {
        $this->actingAs($atendente);
        Livewire::test(Index::class)->assertSee('Próxima página')->call('nextPage')->assertSee('Página anterior');
    });
});

it('telefone repetido gera aviso mas nao bloqueia o cadastro', function () {
    $atendente = R::usuario([Role::Attendant], mfa: false);
    $fim = (string) random_int(1000, 9999);
    $existente = C::criar(F::LOJA_A, 'Existente '.bin2hex(random_bytes(3)), "(85) 97777-{$fim}");

    F::em(F::LOJA_A, function () use ($atendente, $existente, $fim): void {
        $this->actingAs($atendente);
        $t = Livewire::test(Form::class)->set('name', "Repetido {$fim}")->set('phone', "859777 7{$fim}");
        $t->assertSee('Possível cliente repetido')->assertSee($existente->name);
        $t->call('save')->assertHasNoErrors();
        expect(Customer::query()->where('phone_digits', "558597777{$fim}")->count())->toBe(2);
        $repetido = Customer::query()->where('name', "Repetido {$fim}")->firstOrFail();
        Livewire::test(Show::class, ['customer' => $repetido])->assertSee('Possível cliente repetido');
    });
});

it('a tela do cliente mostra o historico vazio e nao oferece dados sensiveis', function () {
    $atendente = R::usuario([Role::Attendant], mfa: false);
    $c = C::criar(F::LOJA_A);

    F::em(F::LOJA_A, function () use ($atendente, $c): void {
        $this->actingAs($atendente);
        $tela = Livewire::test(Show::class, ['customer' => $c])->assertSee('Histórico de ordens de serviço')->assertSee('Nenhuma ordem de serviço ainda.')
            ->assertDontSee('Senha do aparelho');
        // O texto visivel nao oferece CPF. Confere a palavra inteira no texto, sem os atributos: o wire:id sorteado pelo
        // Livewire as vezes contem as letras "CPF" e fazia o teste falhar ao acaso (rodada completa de 2026-11-21).
        expect(strip_tags($tela->html()))->not->toMatch('/\bCPF\b/i');
    });
});

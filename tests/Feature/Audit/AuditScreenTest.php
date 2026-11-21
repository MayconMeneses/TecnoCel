<?php

use App\Domain\Audit\Actions\RecordSecurityEvent;
use App\Domain\Audit\Enums\SecurityEventType;
use App\Domain\Customers\Actions\UpdateCustomer;
use App\Domain\Customers\Data\CustomerData;
use App\Livewire\Audit\Index;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\StockFixture as K;
use Tests\Support\TransitionFixture as X;

// D-55 (tela): so o administrador abre; mostra quem fez o que e quando, com dado pessoal de cliente fora; eventos da
// plataforma (sem loja) nunca aparecem; paginada.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

it('acesso: administrador abre; atendente e tecnico nao; o menu so mostra para o administrador', function () {
    [$admin, $atd, $tec] = [X::admin(), S::atendente(), X::tecnico()];

    C::como($admin);
    $this->get(route('auditoria.index'))->assertOk()->assertSee('Alterações de cadastro');
    $this->get(route('painel'))->assertSee(route('auditoria.index'));
    C::como($atd);
    $this->get(route('auditoria.index'))->assertForbidden();
    $this->get(route('painel'))->assertDontSee(route('auditoria.index'));
    C::como($tec);
    $this->get(route('auditoria.index'))->assertForbidden();
});

it('alteracoes: cliente editado aparece com quem fez e os campos, sem o nome do cliente; filtro por usuario', function () {
    $admin = X::admin();
    $outro = X::admin();
    $c = C::criar(F::LOJA_A, 'Joana Sigilosa '.bin2hex(random_bytes(3)));
    F::em(F::LOJA_A, fn () => app(UpdateCustomer::class)->handle($admin, $c->id, CustomerData::make('Joana Alterada', '(85) 97777-1111', '', '')));

    F::em(F::LOJA_A, function () use ($admin, $outro): void {
        $this->actingAs($admin);
        Livewire::test(Index::class)
            ->assertSee('Cliente alterado')->assertSee('Campos alterados: nome, telefone')->assertSee('Por '.$admin->name)
            ->assertDontSee('Joana')->assertDontSee('97777')
            ->set('usuario', (string) $outro->id)->assertDontSee('Por '.$admin->name);
    });
});

it('estoque e acessos: mostra o movimento do estoque e o acesso da loja; evento da plataforma sem loja nao aparece', function () {
    $admin = X::admin();
    $item = K::item($admin, 3);
    F::em(F::LOJA_A, fn () => app(RecordSecurityEvent::class)->handle(DB::connection(), SecurityEventType::ExportGenerated, F::LOJA_A, ['format' => 'csv'], userId: $admin->id));
    app(RecordSecurityEvent::class)->handle(DB::connection(), SecurityEventType::StoreListed, null, ['count' => 1]);   // plataforma

    F::em(F::LOJA_A, function () use ($admin, $item): void {
        $this->actingAs($admin);
        Livewire::withQueryParams(['fonte' => 'estoque'])->test(Index::class)->assertSee('Entrada: +3 · '.$item->name);
        Livewire::withQueryParams(['fonte' => 'acessos'])->test(Index::class)->assertSee('Relatório exportado')->assertDontSee('Lojas listadas pela plataforma');
    });
});

it('a lista e paginada (25 por pagina) e o periodo maximo e de 366 dias', function () {
    $admin = X::admin();
    for ($i = 0; $i < 27; $i++) {
        K::item($admin, 1);
    }

    F::em(F::LOJA_A, function () use ($admin): void {
        $this->actingAs($admin);
        Livewire::withQueryParams(['fonte' => 'estoque', 'usuario' => (string) $admin->id])->test(Index::class)
            ->assertSee('Página 1 de 2')->call('irPara', 2)->assertSee('Página 2 de 2')
            ->set('de', '2020-01-01')->assertSee('Página 1 de 2');
    });
});

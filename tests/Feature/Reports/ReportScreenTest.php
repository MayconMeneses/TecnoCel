<?php

use App\Domain\Identity\Enums\Role;
use App\Domain\Reports\Period;
use App\Domain\Reports\PeriodChoice;
use App\Domain\Reports\StoreReport;
use App\Livewire\Reports\Index;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\FinanceFixture as M;
use Tests\Support\ReportFixture as RF;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\TransitionFixture as X;

// Lote 5.3 (REQ-029, D-29): telas mensal, anual e por periodo, so para report.view. Os numeros da tela sao os da
// camada Reports (StoreReport), e cada tipo de periodo chega no intervalo certo.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
    $this->ano = random_int(2200, 2900);
});

afterEach(fn () => $this->travelBack());

it('mensal, anual e por periodo mostram os numeros da camada Reports para o periodo escolhido', function () {
    $admin = X::admin();
    $servico = 'troca de conector '.RF::sufixo();
    $this->travelTo(RF::local("{$this->ano}-11-10 10:00"));
    $os = RF::concluida($admin, $servico);
    M::pagar($admin, $os, '120,00');

    $casos = [
        [['tipo' => 'mes', 'ano' => (string) $this->ano, 'mes' => '11'], Period::month($this->ano, 11), "Novembro de {$this->ano}"],
        [['tipo' => 'ano', 'ano' => (string) $this->ano], Period::year($this->ano), "Ano de {$this->ano}"],
        [['tipo' => 'periodo', 'de' => "{$this->ano}-11-10", 'ate' => "{$this->ano}-11-10"], Period::days("{$this->ano}-11-10", "{$this->ano}-11-10"), "10/11/{$this->ano} a 10/11/{$this->ano}"],
    ];
    F::em(F::LOJA_A, function () use ($admin, $casos, $servico): void {
        $this->actingAs($admin);
        foreach ($casos as [$entrada, $periodo, $titulo]) {
            $r = StoreReport::build($periodo);
            $tela = Livewire::test(Index::class);
            foreach ($entrada as $campo => $valor) {
                $tela->set($campo, $valor);
            }
            $tela->assertOk()->assertSee($titulo)->assertSee($servico)
                ->assertSeeHtml('data-ind="completed">'.$r->counts['completed'].'<')
                ->assertSeeHtml('data-ind="pix">'.$r->receipts['pix']->format().'<')
                ->assertSeeHtml('data-ind="revenue">'.$r->result->revenue->format().'<')
                ->assertSeeHtml('data-ind="receivable">'.$r->receivable->format().'<')
                ->assertSee('Exportar CSV');
            expect($r->counts['completed'])->toBeGreaterThanOrEqual(1)->and($r->receipts['pix']->cents())->toBeGreaterThanOrEqual(12000);
        }
    });
});

it('periodo invalido mostra a mensagem na tela, sem erro de servidor e sem numeros', function () {
    $admin = X::admin();
    F::em(F::LOJA_A, function () use ($admin): void {
        $this->actingAs($admin);
        Livewire::test(Index::class)->set('tipo', 'periodo')->set('de', '2026-11-20')->set('ate', '2026-11-10')
            ->assertOk()->assertSee('Período inválido')->assertDontSeeHtml('data-ind=');
        Livewire::test(Index::class)->set('tipo', 'ano')->set('ano', '1999')->assertSee('Informe um ano entre 2000 e 2999.');
        Livewire::test(Index::class)->set('tipo', 'mes')->set('mes', '13')->assertSee('Escolha um mês de 1 a 12.');
        Livewire::test(Index::class)->set('tipo', 'qualquer')->assertSee('Escolha o tipo de relatório');
    });
});

it('abre no mes corrente do fuso da loja', function () {
    $this->travelTo(RF::local('2026-11-30 23:30'));   // ja e 1o de dezembro em UTC
    expect(PeriodChoice::currentMonth()->label())->toBe('Novembro de 2026');
});

it('atendente e tecnico nao abrem relatorios, nem pela rota nem pelo componente; o painel so mostra o link a quem pode', function () {
    $admin = X::admin();
    $atendente = R::usuario([Role::Attendant], mfa: false);
    $tecnico = X::tecnico();

    foreach ([$atendente, $tecnico] as $u) {
        C::como($u);
        $this->get(route('relatorios.index'))->assertForbidden();
        $this->get(route('painel'))->assertOk()->assertDontSee('Relatórios');
        F::em(F::LOJA_A, function () use ($u): void {
            $this->actingAs($u);
            Livewire::test(Index::class)->assertForbidden();
        });
    }
    C::como($admin);
    $this->get(route('relatorios.index'))->assertOk()->assertSee('Relatórios');
    $this->get(route('painel'))->assertOk()->assertSee(route('relatorios.index'));
});

it('mes sem movimento mostra os blocos organizados, sem cor de alerta e com aviso de servicos vazio', function () {
    // 2001: antes de qualquer OS de teste, entao ate a posicao no fim do periodo e zero.
    $admin = X::admin();
    F::em(F::LOJA_A, function () use ($admin): void {
        $this->actingAs($admin);
        Livewire::test(Index::class)->set('tipo', 'mes')->set('ano', '2001')->set('mes', '2')
            ->assertOk()
            ->assertSee(['Aparelhos e ordens de serviço', 'Financeiro', 'Retornos em garantia', 'Serviços realizados'])
            ->assertSee('Nenhum serviço concluído no período.')
            ->assertSee(['Sem movimento no período.', 'Sem movimento nesses 12 meses.'])
            ->assertSeeHtml('data-ind="awaiting_approval">0<')
            ->assertDontSeeHtml('data-tom=')
            ->assertDontSeeHtml('linha-saida');
    });
});

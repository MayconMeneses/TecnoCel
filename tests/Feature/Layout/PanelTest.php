<?php

use App\Domain\Finance\Actions\RecordStoreSale;
use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Reports\PeriodChoice;
use App\Domain\Reports\StoreReport;
use App\Domain\ServiceOrders\Actions\SummarizeOpenOrders;
use App\Livewire\ServiceOrders\Index;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\TransitionFixture as X;

// D-35 (lote 6.6): o painel mostra o fluxo das OS abertas por etapa, com a visibilidade de cada papel, a fila sem
// tecnico para quem atribui e o resumo do mes so para quem ve relatorios. O banco de teste acumula OS de outras
// rodadas, entao a loja A e conferida pela variacao.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

/** @return array<string, int> total por status do resumo do ator */
function etapasDoPainel(User $ator): array
{
    $r = F::em($ator->store_id, fn () => app(SummarizeOpenOrders::class)->handle($ator));

    return array_column(array_map(fn (array $e) => ['s' => $e['etapa']->value, 't' => $e['total']], $r['etapas']), 't', 's');
}

it('administrador: cada OS aberta conta na sua etapa; entregue e cancelada ficam fora; sem tecnico conta na fila', function () {
    $admin = X::admin();
    $tec = X::tecnico();
    $antes = etapasDoPainel($admin);
    $filaAntes = F::em(F::LOJA_A, fn () => app(SummarizeOpenOrders::class)->handle($admin))['sem_tecnico'];

    X::os();                                                   // recebido, sem tecnico
    X::levar(X::os(tecnico: $tec), 'em_conserto');
    X::levar(X::os(tecnico: $tec), 'pronto_consertado');
    X::levar(X::os(tecnico: $tec), 'entregue');

    $depois = etapasDoPainel($admin);
    $variacao = array_filter(array_map(fn (string $s) => $depois[$s] - $antes[$s], array_combine(array_keys($depois), array_keys($depois))));
    expect($variacao)->toBe(['recebido' => 1, 'em_conserto' => 1, 'pronto_para_retirada' => 1])
        ->and(F::em(F::LOJA_A, fn () => app(SummarizeOpenOrders::class)->handle($admin))['sem_tecnico'])->toBe($filaAntes + 1);
});

it('tecnico ve so as OS atribuidas a ele e nao ve a fila; a tela mostra o painel sem valores nem resumo do mes', function () {
    $tec = X::tecnico();
    X::levar(X::os(tecnico: $tec), 'em_diagnostico');
    X::os();

    $r = F::em(F::LOJA_A, fn () => app(SummarizeOpenOrders::class)->handle($tec));
    expect(array_sum(array_column($r['etapas'], 'total')))->toBe(1)->and($r['sem_tecnico'])->toBeNull();

    C::como($tec);
    $this->get('/painel')->assertOk()->assertSee('Ordens em andamento')->assertSee('data-etapa="em_diagnostico"', false)
        ->assertDontSee('data-painel-mes', false)->assertDontSee('data-sem-tecnico', false)->assertDontSee('R$')
        ->assertDontSee('Nova venda')->assertDontSee('Registrar despesa')->assertDontSee('data-tom="ok"', false);
});

it('administrador ve acoes rapidas, as seis etapas com link filtrado e o resumo do mes; atendente ve fluxo e fila sem valores', function () {
    C::como(X::admin());
    $html = $this->get('/painel')->assertOk()->getContent();
    foreach (SummarizeOpenOrders::ETAPAS as $s) {
        expect($html)->toContain('data-etapa="'.$s->value.'"')->toContain('/ordens?status='.$s->value);
    }
    expect($html)->toContain('data-painel-mes')->toContain('Faturamento (recebido)')->toContain('Abrir ordem de serviço')->toContain('data-sem-tecnico')
        ->toContain('data-painel-principais')->toContain('Nova venda')->toContain('Peças e aparelhos')->toContain('Registrar despesa')->toContain('Bem-vindo,');

    $maria = R::usuario([Role::Attendant], F::LOJA_A, mfa: false);
    F::em(F::LOJA_A, fn () => $maria->forceFill(['name' => 'Maria   da Silva Souza'])->save());
    C::como($maria);
    $this->get('/painel')->assertOk()->assertSeeHtml('Bem-vindo, <span data-nome-usuario>Maria da Silva Souza</span>');

    C::como(R::usuario([Role::Attendant], F::LOJA_A, mfa: false));
    $this->get('/painel')->assertOk()->assertSee('data-sem-tecnico', false)->assertDontSee('data-painel-mes', false)->assertDontSee('Faturamento');
});

it('o link da etapa abre a lista ja filtrada por status (filtro no endereco)', function () {
    $admin = X::admin();
    $os = X::levar(X::os(tecnico: X::tecnico()), 'em_conserto');
    $outra = X::os();

    F::em(F::LOJA_A, function () use ($admin, $os, $outra): void {
        $this->actingAs($admin);
        Livewire::withQueryParams(['status' => 'em_conserto'])->test(Index::class)
            ->assertSet('status', 'em_conserto')
            ->set('search', (string) $os->number)->assertSee($os->protocol())
            ->set('search', (string) $outra->number)->assertDontSee($outra->protocol());
    });
});

it('o resumo do mes do painel muda com a venda no balcao e mostra os mesmos numeros do relatorio', function () {
    $admin = X::admin();
    $valor = fn (string $html, string $chave): string => preg_match('#data-mes="'.$chave.'">([^<]*)<#', $html, $m) === 1 ? html_entity_decode($m[1]) : '';
    C::como($admin);
    $antes = $this->get('/painel')->assertOk()->getContent();

    F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)->handle($admin, 'accessory', 'Capinha do painel', '1', '37,00', '', 'pix'));
    $depois = $this->get('/painel')->assertOk()->getContent();
    $relatorio = F::em(F::LOJA_A, fn () => StoreReport::build(PeriodChoice::currentMonth()->period));

    expect($valor($depois, 'sales'))->toBe($relatorio->operations->sales->format())->not->toBe($valor($antes, 'sales'))
        ->and($valor($depois, 'total_revenue'))->toBe($relatorio->operations->totalRevenue->format())->not->toBe($valor($antes, 'total_revenue'))
        ->and($valor($depois, 'revenue'))->toBe($valor($antes, 'revenue'));
});

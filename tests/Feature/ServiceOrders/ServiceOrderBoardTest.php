<?php

use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Actions\BuildServiceOrderBoard;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus as St;
use App\Domain\ServiceOrders\Enums\ServiceOrderTransition as T;
use App\Livewire\ServiceOrders\Index;
use Carbon\CarbonImmutable;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\TransitionFixture as X;

// D-47: quadro das OS. Pendentes, Em conserto, Retirada e Entregues dos ultimos 7 dias; mesma visibilidade da lista;
// sem valores; dias na etapa e avisos de prazo vencido e de pronto esquecido. O banco de teste acumula OS de outras
// execucoes (o quadro mostra ate 60 por coluna): cada teste usa um tecnico novo, que so ve as OS atribuidas a ele.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

/** @return array<string, list<int>> ids por coluna */
function idsDoQuadro(User $ator, CarbonImmutable $agora): array
{
    $q = F::em($ator->store_id, fn () => app(BuildServiceOrderBoard::class)->handle($ator, $agora));

    return array_map(fn (array $c): array => array_map(fn (array $k): int => $k['order']->id, $c['cards']), $q);
}

it('cada OS cai na coluna da sua etapa; entregue so aparece por 7 dias; cancelada fica fora', function () {
    $admin = X::admin();
    $tec = X::tecnico();
    $recebida = X::os(F::LOJA_A, $tec);
    $aguardando = X::levar(X::os(F::LOJA_A, $tec), 'aguardando_peca', $admin);
    $conserto = X::levar(X::os(F::LOJA_A, $tec), 'em_conserto', $admin);
    $pronta = X::levar(X::os(F::LOJA_A, $tec), 'pronto_consertado', $admin);
    $entregue = X::levar(X::os(F::LOJA_A, $tec), 'entregue', $admin);
    $cancelada = X::agir($admin, X::os(F::LOJA_A, $tec), T::Cancel, motivo: 'Cliente desistiu do conserto');

    $q = idsDoQuadro($tec, CarbonImmutable::now());
    expect($q['pendentes'])->toEqualCanonicalizing([$recebida->id, $aguardando->id])
        ->and($q['conserto'])->toBe([$conserto->id])->and($q['retirada'])->toBe([$pronta->id])->and($q['entregues'])->toBe([$entregue->id])
        ->and(array_merge(...array_values($q)))->not->toContain($cancelada->id);

    expect(idsDoQuadro($tec, CarbonImmutable::now()->addDays(8))['entregues'])->toBe([]);
});

it('tecnico ve so as OS atribuidas a ele', function () {
    $tec = X::tecnico();
    $minha = X::os(F::LOJA_A, $tec);
    $outra = X::os(F::LOJA_A, X::tecnico());

    $todas = array_merge(...array_values(idsDoQuadro($tec, CarbonImmutable::now())));
    expect($todas)->toContain($minha->id)->not->toContain($outra->id);
});

it('avisos: prazo vencido, dias na etapa e pronto ha mais de 30 dias', function () {
    $admin = X::admin();
    $tec = X::tecnico();
    $os = S::criar(F::LOJA_A, ['date' => now('America/Fortaleza')->addDay()->format('Y-m-d')], null, $admin);
    S::atribuir($os, $tec);
    $pronta = X::levar(X::os(F::LOJA_A, $tec), 'pronto_consertado', $admin);

    $q = F::em(F::LOJA_A, fn () => app(BuildServiceOrderBoard::class)->handle($tec, CarbonImmutable::now()->addDays(35)));
    $cartao = fn (string $col, int $id) => collect($q[$col]['cards'])->first(fn (array $k): bool => $k['order']->id === $id);
    expect($cartao('pendentes', $os->id)['overdue'])->toBeTrue()->and($cartao('pendentes', $os->id)['stalled'])->toBeTrue()
        ->and($cartao('pendentes', $os->id)['days'])->toBeGreaterThanOrEqual(34)
        ->and($cartao('retirada', $pronta->id)['forgotten'])->toBeTrue()->and($cartao('retirada', $pronta->id)['overdue'])->toBeFalse();
});

it('tela: o quadro e o padrao, sem valores; link de filtro do painel abre a lista; a aba troca a coluna', function () {
    $admin = X::admin();
    $tec = X::tecnico();
    $os = X::levar(X::os(F::LOJA_A, $tec), 'entregue', $admin);

    F::em(F::LOJA_A, function () use ($tec, $os): void {
        $this->actingAs($tec);
        Livewire::test(Index::class)
            ->assertSeeHtml('data-quadro')->assertSee('Pendentes')->assertSee('Em conserto')->assertSee('Retirada')->assertSee('Entregues (7 dias)')
            ->assertSee($os->protocol())->assertDontSee('R$')->assertSee('Ver em lista')
            ->call('$set', 'coluna', 'retirada')->assertSet('coluna', 'retirada')->assertSeeHtml('class="quadro-coluna ativa ');
        Livewire::withQueryParams(['status' => St::InRepair->value])->test(Index::class)
            ->assertDontSeeHtml('data-quadro')->assertSee('Pesquisar por protocolo');
        Livewire::withQueryParams(['view' => 'lista'])->test(Index::class)->assertDontSeeHtml('data-quadro')->assertSee('Ver em quadro');
    });
});

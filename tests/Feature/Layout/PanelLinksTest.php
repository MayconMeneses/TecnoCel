<?php

use App\Domain\Identity\Enums\Role;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\TransitionFixture as X;

// D-63 e D-64 (teste das novidades, 2026-11-27): cada cartao e atalho do painel so aparece para quem pode abrir a tela
// dele (nenhum leva a 403), a saudacao segue a hora da loja e o nome de quem entrou sai escapado.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

afterEach(fn () => Carbon::setTestNow());

/** @return list<string> enderecos dos cartoes de acao e dos atalhos do painel */
function linksDoPainel(string $html): array
{
    preg_match_all('/<a class="(?:acao-principal|atalho)" href="([^"]+)"/', $html, $m);

    return array_map(fn (string $u): string => html_entity_decode($u), $m[1]);
}

it('nenhum cartao ou atalho do painel leva a uma tela proibida, para cada papel', function (string $papel, int $minimo) {
    $ator = match ($papel) {
        'admin' => X::admin(),
        'tecnico' => X::tecnico(),
        default => R::usuario([Role::Attendant], F::LOJA_A, mfa: false),
    };
    C::como($ator);
    $links = linksDoPainel($this->get('/painel')->assertOk()->getContent());

    expect(count($links))->toBeGreaterThanOrEqual($minimo);
    foreach ($links as $url) {
        C::como($ator);
        expect($this->get($url)->status())->toBe(200, $papel.' -> '.$url);
    }
})->with([
    'administrador' => ['admin', 7],
    'atendente' => ['atendente', 4],
    'tecnico' => ['tecnico', 1],
]);

it('a saudacao segue a hora da loja (Fortaleza): madrugada e noite boa noite, manha bom dia, tarde boa tarde', function () {
    $admin = X::admin();
    $casos = ['04:59' => 'Boa noite', '05:00' => 'Bom dia', '11:59' => 'Bom dia', '12:00' => 'Boa tarde', '17:59' => 'Boa tarde', '18:00' => 'Boa noite', '23:59' => 'Boa noite'];
    foreach ($casos as $hora => $saudacao) {
        Carbon::setTestNow(CarbonImmutable::parse('2026-11-27 '.$hora, 'America/Fortaleza')->utc());
        C::como($admin);
        $html = $this->get('/painel')->assertOk()->getContent();
        expect(str_contains($html, '<span class="painel-hora">'.$saudacao.',</span>'))->toBeTrue($hora.' deveria ser '.$saudacao);
    }
});

it('nome com codigo no Bem-vindo sai escapado, e a inicial do circulo aceita acento', function () {
    $ator = R::usuario([Role::Attendant], F::LOJA_A, mfa: false);
    F::em(F::LOJA_A, fn () => $ator->forceFill(['name' => '<script>alert(1)</script> Ágata'])->save());
    C::como($ator);

    $this->get('/painel')->assertOk()->assertDontSee('<script>alert(1)</script>', false)
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt; Ágata', false)
        ->assertSeeHtml('<span class="painel-avatar" aria-hidden="true">&lt;</span>');

    F::em(F::LOJA_A, fn () => $ator->forceFill(['name' => 'Ágata Souza'])->save());
    C::como($ator);
    $this->get('/painel')->assertSeeHtml('<span class="painel-avatar" aria-hidden="true">Á</span>');
});

it('ordem do topo do painel: cartao da loja, depois o titulo Painel, depois o Bem-vindo e as acoes', function () {
    C::como(X::admin());
    $html = $this->get('/painel')->assertOk()->getContent();
    $pos = fn (string $trecho): int => (int) strpos($html, $trecho);

    expect($pos('class="painel-loja"'))->toBeGreaterThan(0)
        ->and($pos('class="painel-loja"'))->toBeLessThan($pos('<h1>Painel</h1>'))
        ->and($pos('<h1>Painel</h1>'))->toBeLessThan($pos('class="painel-saudacao"'))
        ->and($pos('class="painel-saudacao"'))->toBeLessThan($pos('data-painel-principais'));
});

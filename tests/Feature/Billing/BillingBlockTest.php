<?php

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Stock\Models\StockItem;
use Illuminate\Http\Response;
use Illuminate\Testing\TestResponse;
use Tests\Support\AuthFixture as A;
use Tests\Support\BillingFixture as B;
use Tests\Support\RlsFixture;
use Tests\Support\RoleFixture;
use Tests\Support\StockFixture;
use Tests\Support\SupportFixture as S;

// Fase 5, lote 5.3 (D-86, T-22): loja bloqueada por falta de pagamento abre so "Sua mensalidade" e as OS em consulta,
// para todos (inclusive o Suporte); falha aberta sem ligacao ou sem resumo; o MFA do administrador nao cai no bloqueio.

beforeEach(fn () => A::isolarCache());

/** @return array{0: int, 1: User} loja ligada ao Master e um usuario logado nela */
function lojaComUsuario(Role $papel, bool $mfa = true, bool $ligada = true): array
{
    $loja = $ligada ? S::loja()['store'] : B::lojaSemLigacao();
    $user = RoleFixture::usuario([$papel], $loja, mfa: $mfa);
    test()->withSession(A::sessaoDe($user))->actingAs(A::recarregar($user));

    return [$loja, $user];
}

/**
 * Chamada do Livewire pela rota real, com um snapshot tirado antes.
 *
 * @param  array<string, mixed>  $campos
 * @return TestResponse<Response>
 */
function livewireNaLoja(string $snapshot, string $metodo = '', array $campos = []): TestResponse
{
    $chamadas = $metodo === '' ? [] : [['path' => '', 'method' => $metodo, 'params' => []]];

    return test()->withHeader('X-Livewire', '1')->postJson(route('default-livewire.update'), ['components' => [
        ['snapshot' => $snapshot, 'updates' => $campos, 'calls' => $chamadas],
    ]]);
}

/** Snapshot do componente $componente na tela (null = o primeiro da tela). */
function snapshotDe(string $url, ?string $componente = null): string
{
    preg_match_all('/wire:snapshot="([^"]+)"/', (string) test()->get($url)->assertOk()->getContent(), $achados);
    $s = collect($achados[1])->map(fn ($x) => html_entity_decode($x, ENT_QUOTES))
        ->first(fn ($x) => $componente === null || json_decode($x, true)['memo']['name'] === $componente);
    expect($s)->not->toBeNull();

    return (string) $s;
}

it('administrador da loja bloqueada: so mensalidade e OS em consulta; o resto volta para a mensalidade', function () {
    [$loja, $admin] = lojaComUsuario(Role::Administrator);
    B::bloquear($loja);

    $this->get('/painel')->assertRedirect(route('mensalidade'));
    $this->get('/clientes')->assertRedirect(route('mensalidade'));
    $this->get('/estoque')->assertRedirect(route('mensalidade'));
    $this->get('/mensalidade')->assertOk()->assertSee('Loja bloqueada por falta de pagamento');
    $this->get('/ordens')->assertOk()->assertDontSee('href="'.route('painel').'"', false);
    $this->get('/conta/seguranca')->assertOk();
    $this->get('/manifest.webmanifest')->assertOk();
    $this->get('/')->assertRedirect(route('painel'));
    $this->post('/painel/lembrete-fiado')->assertForbidden();
    $this->getJson('/clientes')->assertForbidden();

    $permissoes = RlsFixture::em($loja, fn () => User::query()->findOrFail($admin->id)->permissions());
    expect($permissoes)->toEqualCanonicalizing([Permission::ServiceOrderViewAll, Permission::ServiceOrderViewAssigned,
        Permission::ServiceOrderViewValues, Permission::QuoteView, Permission::AttachmentView, Permission::BillingView]);
});

it('atendente e tecnico da loja bloqueada vao para as OS; a mensalidade e so do administrador', function (Role $papel) {
    [$loja] = lojaComUsuario($papel);
    B::bloquear($loja);

    $this->get('/painel')->assertRedirect(route('ordens.index'));
    $this->get('/mensalidade')->assertForbidden();
    $this->get('/ordens')->assertOk()->assertSee('Fale com o administrador da loja');
})->with([Role::Attendant, Role::Technician]);

it('falha aberta: sem bloqueio, sem resumo, resumo sem bloqueio recebido ou loja sem ligacao, nada muda', function (string $caso) {
    [$loja] = lojaComUsuario(Role::Administrator, ligada: $caso !== 'sem ligacao');
    match ($caso) {
        'em dia' => B::resumo($loja),
        'sem resumo' => null,
        'bloqueio nulo' => B::resumo($loja, ['billing_blocked' => null, 'billing_status' => null]),
        'sem ligacao' => B::bloquear($loja),
        default => throw new LogicException($caso),
    };

    $this->get('/clientes')->assertOk();
    $this->get('/painel')->assertOk()->assertDontSee('data-faixa-cobranca', false);
})->with(['em dia', 'sem resumo', 'bloqueio nulo', 'sem ligacao']);

it('o administrador sem MFA continua obrigado a cadastrar o TOTP na loja bloqueada e depois do desbloqueio', function () {
    [$loja] = lojaComUsuario(Role::Administrator, mfa: false);
    B::bloquear($loja);

    $this->get('/mensalidade')->assertRedirect(route('conta.seguranca'));
    $this->get('/conta/seguranca')->assertOk();

    B::resumo($loja);
    $this->get('/clientes')->assertRedirect(route('conta.seguranca'));
});

it('a troca de senha obrigatoria e o logout continuam abertos na loja bloqueada', function () {
    $loja = S::loja()['store'];
    $user = RoleFixture::usuario([Role::Attendant], $loja, atributos: ['password_must_change' => true]);
    $this->withSession(A::sessaoDe($user))->actingAs(A::recarregar($user));
    B::bloquear($loja);

    $this->get('/senha/trocar')->assertOk();
    $this->post('/senha/trocar', ['current_password' => A::SENHA, 'password' => 'Outra-Senha-Forte-9876', 'password_confirmation' => 'Outra-Senha-Forte-9876'])
        ->assertRedirect()->assertSessionHasNoErrors();
    $this->post('/logout')->assertRedirect();
    $this->assertGuest();
});

it('Livewire na loja bloqueada: leitura passa, escrita e recusada antes do componente e nada e gravado', function () {
    [$loja, $admin] = lojaComUsuario(Role::Administrator);
    $item = StockFixture::item($admin, 5);
    $estoque = snapshotDe('/estoque/'.$item->public_id, 'stock.show');
    $ordens = snapshotDe('/ordens');
    B::bloquear($loja);

    livewireNaLoja($ordens)->assertOk();
    // A recusa vem da lista fechada (antes do componente), nao so da Policy: a mensagem e a do bloqueio.
    livewireNaLoja($estoque, 'adjust', ['adjustDelta' => '-1', 'adjustReason' => 'Contagem'])->assertForbidden()
        ->assertJsonPath('message', fn (string $m) => str_starts_with($m, 'Loja bloqueada por falta de pagamento'));

    expect(RlsFixture::em($loja, fn () => StockItem::query()->findOrFail($item->id)->balance()))->toBe(5);
});

<?php

use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Licensing\Gateways\MasterApiGateway;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\AuthFixture as A;
use Tests\Support\BillingFixture as B;
use Tests\Support\RoleFixture;
use Tests\Support\SupportFixture as S;

// Fase 5, lote 5.4 (D-86): "Sua mensalidade" so le o resumo; o botao pede o link ao Master fora de transacao e so
// segue para o Mercado Pago. Faixa de atraso so para quem paga; de bloqueio, para todos.

beforeEach(fn () => A::isolarCache());

/** @return array{0: array{store: int, client: int, key: string}, 1: User} loja ligada e um usuario logado nela */
function lojaDaMensalidade(Role $papel = Role::Administrator, bool $mfa = true): array
{
    $loja = S::loja();
    $user = RoleFixture::usuario([$papel], $loja['store'], mfa: $mfa);
    test()->withSession(A::sessaoDe($user))->actingAs(A::recarregar($user));

    return [$loja, $user];
}

it('mostra valor, plano, vencimento e situacao do ultimo resumo; sem resumo, avisa que ainda nao chegou', function () {
    [$loja] = lojaDaMensalidade();
    $this->get('/mensalidade')->assertOk()->assertSee('ainda não chegaram', false)->assertDontSee('data-pagar', false);

    B::resumo($loja['store'], ['billing_status' => 'past_due', 'past_due_since' => '2026-12-15 12:00:00+00:00', 'grace_ends_at' => '2026-12-20 12:00:00+00:00']);
    $this->get('/mensalidade')->assertOk()->assertSee('Em atraso')->assertSee('R$ 159,90')->assertSee('Tecnocel')
        ->assertSee('20/12/2026')->assertSee('data-pagar', false);

    B::resumo($loja['store'], ['billing_status' => 'active', 'auto_billing' => true]);
    $this->get('/mensalidade')->assertOk()->assertSee('Em dia')->assertSee('Próxima cobrança')->assertDontSee('data-pagar', false);
});

it('no teste: diz que a primeira cobranca so vem no fim dele, na data de Fortaleza e nao na de Londres', function () {
    [$loja] = lojaDaMensalidade();
    // 23h30 do dia 30 em Fortaleza ja e dia 31 em UTC.
    B::resumo($loja['store'], ['billing_status' => 'trial', 'billing_period_end' => '2026-12-31 02:30:00+00:00', 'billing_fetched_at' => '2026-12-24 01:15:00+00:00']);

    $this->get('/mensalidade')->assertOk()->assertSee('A primeira cobrança só acontece no fim do teste, em 30/12/2026.')
        ->assertSee('23/12/2026 22:15')->assertDontSee('31/12/2026')->assertDontSee('liberada em até 5 minutos');
});

it('cancelada com o mes pago: aberta ate o fim do periodo e sem cobranca antes; depois diz que foi cancelada (D-110)', function () {
    [$loja] = lojaDaMensalidade();
    B::resumo($loja['store'], ['billing_status' => 'cancel_at_period_end', 'billing_blocked' => false, 'auto_billing' => false, 'billing_period_end' => '2027-01-22 15:00:00+00:00']);
    $this->get('/mensalidade')->assertOk()->assertSee('Cancela no fim do período')->assertSee('continua funcionando até 22/01/2027')
        ->assertSee('Funciona até')->assertSee('no fim do período já pago, em 22/01/2027')->assertSee('data-pagar', false)->assertDontSee('bloqueada');

    B::resumo($loja['store'], ['billing_status' => 'canceled', 'billing_blocked' => true, 'auto_billing' => false]);
    $this->get('/mensalidade')->assertOk()->assertSee('A mensalidade foi cancelada')->assertSee('Mensalidade cancelada: loja bloqueada.')
        ->assertSee('data-pagar', false)->assertDontSee('por falta de pagamento');
});

it('faixa de atraso so para quem paga; faixa de bloqueio para todos', function () {
    [$loja] = lojaDaMensalidade();
    $atendente = RoleFixture::usuario([Role::Attendant], $loja['store']);
    B::resumo($loja['store'], ['billing_status' => 'past_due', 'grace_ends_at' => '2026-12-20 12:00:00+00:00']);

    $this->get('/painel')->assertOk()->assertSee('Mensalidade em atraso')->assertSee('20/12/2026');
    $this->withSession(A::sessaoDe($atendente))->actingAs(A::recarregar($atendente));
    $this->get('/painel')->assertOk()->assertDontSee('data-faixa-cobranca', false);

    B::bloquear($loja['store']);
    $this->get('/ordens')->assertOk()->assertSee('Loja bloqueada por falta de pagamento')->assertDontSee('Ver sua mensalidade');
});

/** O navegador barra o redirecionamento de formulario para outro site (CSP form-action): a ida tem de ser por uma pagina 200. */
/** @param TestResponse<Response> $resposta */
function abreOMercadoPago(TestResponse $resposta, string $link): void
{
    $resposta->assertOk()->assertHeaderMissing('Location')
        ->assertSee('<meta http-equiv="refresh" content="0;url='.e($link).'">', false)->assertSee('href="'.e($link).'" data-abrir-pagamento', false);
    expect((string) $resposta->headers->get('Content-Security-Policy'))->toContain("form-action 'self';");
}

it('pagar: pede o link ao Master com plano, e-mail e volta, fora de transacao, e segue para o Mercado Pago', function () {
    [$loja, $admin] = lojaDaMensalidade();
    B::bloquear($loja['store']);
    $chamadas = [];
    S::master(['billing.changePlan' => fn () => ['checkoutUrl' => 'https://www.mercadopago.com.br/subscriptions/checkout?preapproval_id=x']], $chamadas);
    config(['app.url' => 'https://tecnocel.teste.local']);

    abreOMercadoPago($this->post('/mensalidade/pagar'), 'https://www.mercadopago.com.br/subscriptions/checkout?preapproval_id=x');

    expect($chamadas)->toHaveCount(1)->and($chamadas[0][0])->toBe('billing.changePlan')
        ->and($chamadas[0][1])->toBe(['planKey' => 'tecnocel_mensal', 'payerEmail' => $admin->email, 'backUrl' => 'https://tecnocel.teste.local/mensalidade'])
        ->and($chamadas[0][2])->toBe('Bearer '.$loja['key']);
});

it('pagar: espera ate 20 s pelo Mercado Pago; as outras chamadas ao Master seguem com 5 s', function () {
    config(['tecnocel.master.url' => S::MASTER]);
    $limites = [];
    Http::fake(function (Request $req, array $opcoes) use (&$limites) {
        $limites[] = [$opcoes['timeout'], $opcoes['connect_timeout']];

        return Http::response(['result' => ['data' => ['applied' => true]]]);
    });
    $master = app(MasterApiGateway::class);
    $master->mutation('chave', 'billing.changePlan', []);
    $master->mutation('chave', 'support.end', []);

    expect($limites)->toBe([[20, 5], [5, 5]]);
});

it('pagar: o limite de tentativas e so do botao; relatos de CSP do mesmo IP nao gastam (achado do teste de navegador)', function () {
    [$loja] = lojaDaMensalidade();
    B::bloquear($loja['store']);
    $chamadas = [];
    S::master(['billing.changePlan' => fn () => ['checkoutUrl' => 'https://www.mercadopago.com.br/subscriptions/checkout?preapproval_id=y']], $chamadas);

    for ($i = 0; $i < 7; $i++) {
        $this->postJson('/csp-report', ['csp-report' => ['violated-directive' => 'style-src-elem']]);
    }
    abreOMercadoPago($this->post('/mensalidade/pagar'), 'https://www.mercadopago.com.br/subscriptions/checkout?preapproval_id=y');
    expect($chamadas)->toHaveCount(1);
});

it('pagar: link fora do Mercado Pago, erro do Master ou nada a pagar voltam para a mensalidade com aviso', function (Closure $resposta, string $aviso) {
    [$loja] = lojaDaMensalidade();
    B::resumo($loja['store']);
    S::master(['billing.changePlan' => $resposta]);

    $this->post('/mensalidade/pagar')->assertRedirect(route('mensalidade'));
    $this->get('/mensalidade')->assertSee($aviso, false);
})->with([
    'outro site' => [fn () => ['checkoutUrl' => 'https://mercadopago.com.br.golpe.teste/x'], 'Não foi possível abrir o pagamento'],
    'http' => [fn () => ['checkoutUrl' => 'http://www.mercadopago.com.br/x'], 'Não foi possível abrir o pagamento'],
    'erro do Master' => [fn () => Http::response(['error' => ['message' => 'x']], 400), 'Não foi possível abrir o pagamento'],
    'ja pago' => [fn () => ['applied' => true], 'já está em dia'],
]);

it('pagar: atendente, administrador sem MFA, sem sessao ou sem resumo nao chamam o Master', function (string $caso) {
    $chamadas = [];
    S::master(['billing.changePlan' => fn () => ['checkoutUrl' => 'https://www.mercadopago.com.br/x']], $chamadas);
    [$loja] = lojaDaMensalidade($caso === 'atendente' ? Role::Attendant : Role::Administrator, mfa: $caso !== 'sem MFA');
    if ($caso !== 'sem resumo') {
        B::bloquear($loja['store']);
    }
    if ($caso === 'sem sessao') {
        auth()->guard('web')->logout();
        $this->flushSession();
    }

    $resposta = $this->post('/mensalidade/pagar');

    match ($caso) {
        'atendente', 'sem MFA' => $resposta->assertForbidden(),
        'sem sessao' => $resposta->assertRedirect(route('login')),
        'sem resumo' => $resposta->assertRedirect(route('mensalidade')),
        default => throw new LogicException($caso),
    };
    expect($chamadas)->toBe([]);
})->with(['atendente', 'sem MFA', 'sem sessao', 'sem resumo']);

it('mensalidade zero (D-88 do Master): mostra "Sem cobranca", sem botao de pagar, e o pagar nem chama o Master', function () {
    [$loja] = lojaDaMensalidade();
    $chamadas = [];
    S::master(['billing.changePlan' => fn () => ['checkoutUrl' => 'https://www.mercadopago.com.br/x']], $chamadas);
    B::resumo($loja['store'], ['billing_status' => 'ended', 'billing_blocked' => false, 'billing_amount' => '0.00']);

    $this->get('/mensalidade')->assertOk()->assertSee('Sem cobrança')->assertSee('data-sem-cobranca', false)->assertSee('R$ 0,00')
        ->assertDontSee('data-pagar', false)->assertDontSee('encerrado');
    $this->get('/ordens')->assertOk()->assertDontSee('Loja bloqueada por falta de pagamento');

    $this->post('/mensalidade/pagar')->assertRedirect(route('mensalidade'));
    $this->get('/mensalidade')->assertSee('sem cobrança: não há nada para pagar', false);
    expect($chamadas)->toBe([]);
});

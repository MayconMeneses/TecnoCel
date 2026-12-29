<?php

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Route as Rota;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
use Tests\Support\AuthFixture as A;
use Tests\Support\EnforcedRequestForgery;
use Tests\Support\RlsFixture as F;
use Tests\Support\WebhookFixture as W;

// TM-06 e TM-14 (lote 6.1): inventario das rotas. Rota nova que muda estado, ou fora do grupo web, so entra revisada
// (a lista abaixo muda junto). CSRF religado de proposito: o Laravel o desliga em APP_ENV=testing (T-13).

/**
 * "METODO uri" de cada rota, com o prefixo sorteado do Livewire normalizado.
 *
 * @return list<string>
 */
function inventarioDeRotas(callable $filtro): array
{
    $linhas = [];
    foreach (Route::getRoutes()->getRoutes() as $r) {
        foreach (array_diff($r->methods(), ['HEAD']) as $metodo) {
            if ($filtro($r, $metodo)) {
                $linhas[] = $metodo.' '.preg_replace('/^livewire-[0-9a-f]+/', 'livewire', $r->uri());
            }
        }
    }
    sort($linhas);

    return array_values(array_unique($linhas));
}

const ROTAS_QUE_MUDAM_ESTADO = [
    'DELETE user/two-factor-authentication',
    // Fase 3 (T-20, docs/PLATFORM_API.md 3.2): so antecipa a tarefa de licenca; sem sessao, limite de 5 por minuto.
    'POST api/webhooks/license-refresh',
    // D-109: criacao da senha pelo link de ativacao (codigo de uso unico, CSRF, 10 por minuto).
    'POST ativar',
    'POST csp-report',
    // D-96: escolha da loja no login (senha ja conferida, CSRF, 10 por minuto).
    'POST entrar/loja',
    // D-114: impressora termica (printer.configure, CSRF; so pega e responde cupom da propria loja).
    'POST impressao/cupons/{job}/resultado', 'POST impressao/postos/{device}/proximo',
    'POST livewire/update',
    'POST livewire/upload-file',
    'POST login',
    'POST logout',
    // Fase 5 (D-86): botao de pagar a mensalidade (billing.view, MFA e troca de senha conferidos no controller; 6 por minuto).
    'POST mensalidade/pagar',
    // D-68: o "x" do lembrete de fechamento (auth, report.view, CSRF).
    'POST painel/lembrete-fechamento',
    // D-72: o "x" do aviso de fiado (auth, report.view, CSRF).
    'POST painel/lembrete-fiado',
    // Fase 3 (T-20, docs/PLATFORM_API.md 3.1): cadastro pelo Master, com assinatura HMAC, nonce e limite de 10 por minuto.
    'POST platform/stores', 'POST platform/stores/delete', 'POST platform/stores/release-email',
    'POST senha/trocar',
    // Fase 4 (D-81, T-21): entrada pelo link do Master (token do fragmento, 10 por minuto) e saida do suporte; CSRF do grupo web.
    'POST suporte/entrar',
    'POST suporte/sair',
    'POST two-factor-challenge',
    'POST user/confirm-password',
    'POST user/confirmed-two-factor-authentication',
    'POST user/two-factor-authentication',
    'POST user/two-factor-recovery-codes',
    'POST webhooks/whatsapp',
];

it('so as rotas revisadas aceitam metodo que muda estado; nenhuma rota de negocio muda estado por GET', function () {
    expect(inventarioDeRotas(fn (Rota $r, string $m) => $m !== 'GET'))->toBe(ROTAS_QUE_MUDAM_ESTADO);
});

it('fora do grupo web (sem sessao nem CSRF) ficam so saude, versao, webhooks, cadastro assinado e os estaticos do Livewire', function () {
    $fora = inventarioDeRotas(fn (Rota $r) => ! in_array('web', $r->gatherMiddleware(), true));
    $estaticos = array_filter($fora, fn (string $l) => preg_match('#^GET livewire/(css|js)/|^GET livewire/livewire\.(csp\.)?min\.js(\.map)?$#', $l) === 1);

    // D-99: a pagina do cliente (codigo assinado, 60 por minuto, so leitura) nao usa sessao.
    expect(array_values(array_diff($fora, $estaticos)))->toBe([
        'GET acompanhar/{token}', 'GET readyz', 'GET up', 'GET versao', 'GET version', 'GET webhooks/whatsapp',
        'POST api/webhooks/license-refresh', 'POST platform/stores', 'POST platform/stores/delete', 'POST platform/stores/release-email', 'POST webhooks/whatsapp',
    ])
        ->and($fora)->not->toContain('GET storage/{path}', 'PUT storage/{path}');
});

it('toda rota web que muda estado recusa requisicao sem token CSRF (419), menos o relatorio da CSP', function () {
    $this->app->bind(PreventRequestForgery::class, EnforcedRequestForgery::class);
    $user = A::usuario();
    $this->withSession(A::sessaoDe($user))->actingAs($user);
    $foraDoWeb = ['POST api/webhooks/license-refresh', 'POST csp-report', 'POST platform/stores', 'POST platform/stores/delete', 'POST platform/stores/release-email', 'POST webhooks/whatsapp'];
    $web = array_filter(ROTAS_QUE_MUDAM_ESTADO, fn (string $l) => ! in_array($l, $foraDoWeb, true));

    $prefixo = collect(Route::getRoutes()->getRoutes())->map(fn (Rota $r) => $r->uri())
        ->first(fn (string $u) => preg_match('/^livewire-[0-9a-f]+\/update$/', $u) === 1);
    $respostas = [];
    foreach ($web as $linha) {
        [$metodo, $uri] = explode(' ', $linha, 2);
        $uri = preg_replace('/^livewire\//', dirname((string) $prefixo).'/', $uri);
        $respostas[$linha] = $this->call($metodo, '/'.preg_replace('/\{\w+\}/', '00000000-0000-4000-8000-000000000000', $uri))->getStatusCode();
    }

    expect($respostas)->toBe(array_fill_keys($web, 419));
});

it('com CSRF ligado, o webhook assinado da Meta e o relatorio da CSP continuam passando', function () {
    $this->app->bind(PreventRequestForgery::class, EnforcedRequestForgery::class);
    W::configurar();
    Queue::fake();
    $m = W::mensagem(F::LOJA_A);

    W::enviar($m['account']->phone_number_id, [W::status($m['wamid'], 'delivered')])->assertOk();
    $this->call('POST', '/csp-report', [], [], [], ['CONTENT_TYPE' => 'application/csp-report'], '{"csp-report":{}}')->assertNoContent();
});

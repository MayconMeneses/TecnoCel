<?php

use App\Domain\Identity\Enums\Role;
use App\Domain\Stock\Models\StockItem;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\Support\AuthFixture as A;
use Tests\Support\PlatformFixture as P;
use Tests\Support\RlsFixture;
use Tests\Support\RoleFixture;
use Tests\Support\StockFixture;
use Tests\Support\SupportFixture as S;

// Fase 4, lote 4.4 (D-81, D-85, T-21): checkSession com cache de 15 s, Master fora derruba a sessao, escrita so da
// lista fechada, so em "alteracao" e so com logWrite aceito; HTTP sempre fora de transacao (o falso confere).

beforeEach(fn () => A::isolarCache());

/**
 * Loja com um produto, o suporte dentro dela e o Master falso respondendo com $modo e $log.
 *
 * @param  list<array{0: string, 1: array<string, mixed>, 2: string, 3: string}>  $chamadas
 * @return array{0: array{store: int, client: int, key: string}, 1: StockItem}
 */
function suporteNaLoja(string $modo = 'alteracao', ?Closure $log = null, ?Closure $check = null, array &$chamadas = []): array
{
    $loja = S::loja();
    $admin = RoleFixture::usuario([Role::Administrator], $loja['store']);
    $item = StockFixture::item($admin, 5, preco: '50,00');
    S::master([
        'support.redeem' => fn () => S::resgate(55),
        'support.checkSession' => $check ?? fn () => ['active' => true, 'mode' => $modo],
        'support.logWrite' => $log ?? fn () => ['accepted' => true],
        'support.end' => fn () => ['ok' => true],
    ], $chamadas);
    test()->post('/suporte/entrar', ['token' => S::TOKEN, 'cliente' => $loja['client']])->assertRedirect();

    return [$loja, $item];
}

/**
 * Chama uma acao do componente pela rota real do Livewire (passa pela guarda), com o snapshot tirado da tela.
 *
 * @param  array<string, mixed>  $campos
 * @return TestResponse<Response>
 */
function acaoLivewire(string $url, string $componente, string $metodo, array $campos = []): TestResponse
{
    $html = test()->get($url)->assertOk()->getContent();
    preg_match_all('/wire:snapshot="([^"]+)"/', $html, $achados);
    $snapshot = collect($achados[1])->map(fn ($s) => html_entity_decode($s, ENT_QUOTES))->first(fn ($s) => json_decode($s, true)['memo']['name'] === $componente);
    expect($snapshot)->not->toBeNull();

    return test()->withHeader('X-Livewire', '1')->postJson(route('default-livewire.update'), ['components' => [
        ['snapshot' => $snapshot, 'updates' => $campos, 'calls' => [['path' => '', 'method' => $metodo, 'params' => []]]],
    ]]);
}

function precoDe(StockItem $item): string
{
    return RlsFixture::em($item->store_id, fn () => StockItem::query()->findOrFail($item->id)->sale_price->toDecimalString());
}

it('confere a sessao no Master no maximo a cada 15 s', function () {
    $chamadas = [];
    [, $item] = suporteNaLoja(chamadas: $chamadas);
    $checks = function () use (&$chamadas): int {
        return count(array_filter($chamadas, fn ($c) => $c[0] === 'support.checkSession'));
    };

    $this->get('/estoque')->assertOk();
    $this->get('/estoque/'.$item->public_id)->assertOk();
    expect($checks())->toBe(1);
    $this->travel(16)->seconds();
    $this->get('/estoque')->assertOk();
    expect($checks())->toBe(2);
});

it('sessao encerrada no Master, Master fora do ar ou prazo vencido derrubam o suporte', function (Closure $check, string $motivo) {
    [$loja] = suporteNaLoja(check: $check);

    $this->get('/estoque')->assertRedirect(route('suporte.encerrado'));
    expect(Auth::check())->toBeFalse();
    $sessao = RlsFixture::em($loja['store'], fn () => DB::table('support_sessions')->first());
    expect($sessao->ended_at)->not->toBeNull();
    $fim = RlsFixture::em($loja['store'], fn () => DB::table('audit_entries')->where('action', 'support_ended')->value('changes'));
    expect(json_decode($fim, true)['motivo']['para'])->toBe($motivo);
    $this->get('/estoque')->assertRedirect(route('login'));
})->with([
    'encerrada' => [fn () => ['active' => false], 'encerrada'],
    'rede' => [fn () => throw new ConnectionException('fora'), 'sem_master'],
    '500' => [fn () => Http::response('x', 500), 'sem_master'],
    'resposta estranha' => [fn () => ['active' => 'sim'], 'encerrada'],
]);

it('com o prazo vencido sai sem perguntar ao Master', function () {
    $chamadas = [];
    suporteNaLoja(chamadas: $chamadas);
    $this->travel(2)->hours();

    $this->get('/estoque')->assertRedirect(route('suporte.encerrado'));
    expect(collect($chamadas)->pluck(0)->all())->toBe(['support.redeem']);
});

it('em alteracao, corrigir o produto pede o logWrite antes e grava com a sessao na Auditoria', function () {
    $chamadas = [];
    [$loja, $item] = suporteNaLoja('alteracao', chamadas: $chamadas);

    acaoLivewire('/estoque/'.$item->public_id, 'stock.show', 'update', ['editPrice' => '61,90'])->assertOk();

    expect(precoDe($item))->toBe('61.90');
    $log = collect($chamadas)->first(fn ($c) => $c[0] === 'support.logWrite');
    expect($log[1])->toMatchArray(['supportSessionId' => 55, 'procedurePath' => 'stock.item.update'])
        ->and(json_decode($log[3], true)['summary'])->toBe(['fields' => ['editPrice'], 'ids' => [], 'codes' => ['componente' => 'stock_show', 'metodo' => 'update'], 'flags' => []])
        ->and($log[2])->toBe('Bearer '.$loja['key']);
    // Formato exato do supportWriteSummarySchema do Master (z.object estrito): as quatro chaves, ids e flags como objeto.
    $resumo = json_decode($log[3])->summary;
    expect(array_keys((array) $resumo))->toBe(['fields', 'ids', 'codes', 'flags'])
        ->and($resumo->ids)->toBeInstanceOf(stdClass::class)->and($resumo->flags)->toBeInstanceOf(stdClass::class);
    $auditoria = RlsFixture::em($loja['store'], fn () => DB::table('audit_entries')->where('action', 'stock_item_updated')->first());
    $sessao = RlsFixture::em($loja['store'], fn () => DB::table('support_sessions')->value('id'));
    expect($auditoria->support_session_id)->toBe($sessao);
});

it('o resumo do logWrite so leva nomes de campo que o Master aceita', function () {
    $chamadas = [];
    [, $item] = suporteNaLoja('alteracao', chamadas: $chamadas);
    acaoLivewire('/estoque/'.$item->public_id, 'stock.show', 'adjust', ['adjustDelta' => '-1', 'adjustReason' => 'Contagem', 'a.b' => 'x', '_x' => 'y']);

    $log = collect($chamadas)->first(fn ($c) => $c[0] === 'support.logWrite');
    expect($log[1]['summary']['fields'])->toBe(['adjustDelta', 'adjustReason']);
});

it('o ajuste de quantidade passa com o logWrite aceito, sem senha', function () {
    [, $item] = suporteNaLoja('alteracao');
    acaoLivewire('/estoque/'.$item->public_id, 'stock.show', 'adjust', ['adjustDelta' => '-2', 'adjustReason' => 'Contagem errada'])->assertOk();
    expect(StockFixture::saldo($item))->toBe(3);
});

it('em leitura, a escrita e recusada sem chamar o logWrite', function () {
    $chamadas = [];
    [$loja, $item] = suporteNaLoja('leitura', chamadas: $chamadas);

    acaoLivewire('/estoque/'.$item->public_id, 'stock.show', 'update', ['editPrice' => '99,00'])->assertForbidden();
    expect(precoDe($item))->toBe('50.00')->and(collect($chamadas)->pluck(0))->not->toContain('support.logWrite')
        ->and(collect(P::eventosDaLoja($loja['store']))->pluck('type'))->toContain('support_write_refused');
});

it('logWrite recusado, sem accepted ou com erro: nada e gravado e a sessao e conferida de novo', function (Closure $log) {
    $chamadas = [];
    [, $item] = suporteNaLoja('alteracao', $log, chamadas: $chamadas);

    acaoLivewire('/estoque/'.$item->public_id, 'stock.show', 'update', ['editPrice' => '99,00'])->assertForbidden();
    expect(precoDe($item))->toBe('50.00');
    $antes = count($chamadas);
    $this->get('/estoque')->assertOk();
    expect($chamadas[$antes][0])->toBe('support.checkSession');
})->with([
    'recusado' => [fn () => ['accepted' => false]],
    'sem campo' => [fn () => ['ok' => true]],
    'texto' => [fn () => ['accepted' => 'true']],
    '400' => [fn () => Http::response(['error' => ['message' => 'resumo invalido']], 400)],
    'rede' => [fn () => throw new ConnectionException('fora')],
]);

it('acao fora da lista e recusada mesmo em alteracao, sem logWrite', function () {
    $chamadas = [];
    [, $item] = suporteNaLoja('alteracao', chamadas: $chamadas);

    acaoLivewire('/estoque/'.$item->public_id, 'stock.show', 'archive')->assertForbidden();
    acaoLivewire('/estoque/'.$item->public_id, 'stock.show', 'entry', ['entryQuantity' => '3', 'entryCost' => '10,00'])->assertForbidden();
    $this->post('/painel/lembrete-fiado')->assertForbidden();
    expect(StockFixture::saldo($item))->toBe(5)->and(collect($chamadas)->pluck(0))->not->toContain('support.logWrite');
});

it('em alteracao a tela do item esconde "Dar entrada" e "Arquivar" do suporte; o administrador continua vendo', function () {
    [$loja, $item] = suporteNaLoja('alteracao');
    $admin = RoleFixture::usuario([Role::Administrator], $loja['store']);
    A::ativarMfa($admin);

    $tela = $this->get('/estoque/'.$item->public_id)->assertOk();
    $tela->assertSee('wire:submit="adjust"', false)->assertSee('wire:submit="update"', false)->assertDontSee('wire:submit="entry"', false);
    acaoLivewire('/estoque/'.$item->public_id, 'stock.show', 'adjust', ['adjustDelta' => '-5', 'adjustReason' => 'Zerar'])->assertOk();
    expect(StockFixture::saldo($item))->toBe(0);
    $this->get('/estoque/'.$item->public_id)->assertOk()->assertDontSee('wire:click="archive"', false);

    Auth::forgetGuards();
    $this->withSession(A::sessaoDe($admin))->get('/estoque/'.$item->public_id)->assertOk()
        ->assertSee('wire:submit="entry"', false)->assertSee('wire:click="archive"', false);
});

it('as areas fechadas e as bloqueadas negam pela URL', function (string $url) {
    suporteNaLoja('alteracao');
    $this->get($url)->assertForbidden();
})->with(['/usuarios', '/clientes', '/loja/dados', '/loja/pagamentos', '/relatorios', '/auditoria', '/vendas', '/despesas', '/fiado', '/ordens/nova']);

it('em leitura, as chamadas sem escrita passam pela guarda sem logWrite (busca do estoque, paginacao)', function () {
    $chamadas = [];
    suporteNaLoja('leitura', chamadas: $chamadas);

    acaoLivewire('/estoque', 'stock', 'scan')->assertOk();
    acaoLivewire('/ordens', 'service-orders', 'nextPage')->assertOk();
    expect(collect($chamadas)->pluck(0))->not->toContain('support.logWrite');
});

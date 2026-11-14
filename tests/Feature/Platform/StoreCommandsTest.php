<?php

use App\Domain\Stores\PlatformConnection;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Tests\Support\PlatformFixture as P;

// D-13 / lote 1.3: comandos de plataforma. Exigem a credencial do dono (servico "platform").
beforeEach(function () {
    if (! P::donoDisponivel()) {
        $this->markTestSkipped('NOT_RUN: credencial do dono ausente neste ambiente (rode no servico platform).');
    }
    config(['logging.channels.security.path' => sys_get_temp_dir().'/tecnocel-sec-'.bin2hex(random_bytes(4)).'.log']);
    Log::forgetChannel('security');
});

function criarLoja(string $nome): int
{
    Artisan::call('platform:store-create', ['name' => $nome, '--operator' => 'teste.op']);

    return (int) PlatformConnection::get()->table('stores')->where('name', $nome)->value('id');
}

function lojaDe(int $id): object
{
    return (object) (array) PlatformConnection::get()->table('stores')->where('id', $id)->first();
}

/** @return list<object> */
function eventosDe(int $id, string $tipo): array
{
    return P::eventos(fn ($e) => $e->type === $tipo && (json_decode($e->context, true)['store_id'] ?? null) === $id);
}

it('o dono grava no banco de teste e e o papel tecnocel_owner', function () {
    $r = PlatformConnection::get()->selectOne('select current_user as u, current_database() as d');

    expect($r->u)->toBe('tecnocel_owner')->and($r->d)->toBe('tecnocel_test');
});

it('criar loja: grava a loja ativa e o evento store_created com operador, hora e loja', function () {
    $nome = P::nomeUnico();
    $this->artisan('platform:store-create', ['name' => $nome, '--operator' => 'maycon.m'])
        ->expectsOutputToContain('Loja criada')->assertExitCode(Command::SUCCESS);

    $loja = PlatformConnection::get()->table('stores')->where('name', $nome)->first();
    expect($loja->status)->toBe('active')->and($loja->suspended_at)->toBeNull();
    $eventos = eventosDe((int) $loja->id, 'store_created');
    expect($eventos)->toHaveCount(1)
        ->and($eventos[0]->store_id)->toBe((int) $loja->id)
        ->and($eventos[0]->severity)->toBe('info')
        ->and(json_decode($eventos[0]->context, true))->toEqual(['operator' => 'maycon.m', 'store_id' => (int) $loja->id])
        ->and(abs(strtotime($eventos[0]->occurred_at) - time()))->toBeLessThan(120);
});

it('criar loja repetida e seguro: nao duplica (nem com outra caixa) e nao grava outro evento', function () {
    $nome = P::nomeUnico();
    $id = criarLoja($nome);
    $this->artisan('platform:store-create', ['name' => strtoupper($nome), '--operator' => 'teste.op'])
        ->expectsOutputToContain('ja existe')->assertExitCode(Command::SUCCESS);

    expect(PlatformConnection::get()->table('stores')->whereRaw('lower(name) = ?', [strtolower($nome)])->count())->toBe(1)
        ->and(eventosDe($id, 'store_created'))->toHaveCount(1);
});

it('entrada invalida e recusada sem tocar o banco', function () {
    $antes = PlatformConnection::get()->table('stores')->count();
    $this->artisan('platform:store-create', ['name' => "x'; drop table stores;--", '--operator' => 'teste.op'])->assertExitCode(Command::INVALID);
    $this->artisan('platform:store-create', ['name' => P::nomeUnico()])->assertExitCode(Command::INVALID);
    $this->artisan('platform:store-create', ['name' => P::nomeUnico(), '--operator' => 'a b'])->assertExitCode(Command::INVALID);
    $this->artisan('platform:store-suspend', ['id' => '1 OR 1=1', '--operator' => 'teste.op', '--reason' => 'motivo', '--force' => true])->assertExitCode(Command::INVALID);

    expect(PlatformConnection::get()->table('stores')->count())->toBe($antes);
});

it('suspender com --force: marca a loja, guarda o motivo na loja e grava evento sem o texto do motivo', function () {
    $id = criarLoja(P::nomeUnico());
    $this->artisan('platform:store-suspend', ['id' => $id, '--operator' => 'maycon.m', '--reason' => 'cobranca pendente', '--force' => true])
        ->expectsOutputToContain('suspensa')->assertExitCode(Command::SUCCESS);

    $loja = lojaDe($id);
    expect($loja->status)->toBe('suspended')->and($loja->suspended_at)->not->toBeNull()->and($loja->suspended_reason)->toBe('cobranca pendente');
    $eventos = eventosDe($id, 'store_suspended');
    expect($eventos)->toHaveCount(1)->and($eventos[0]->severity)->toBe('warning')
        ->and($eventos[0]->context)->not->toContain('cobranca')
        ->and(json_decode($eventos[0]->context, true)['operator'])->toBe('maycon.m');
});

it('suspender pede confirmacao: recusar nao altera nada; confirmar suspende', function () {
    $id = criarLoja(P::nomeUnico());
    $args = ['id' => $id, '--operator' => 'teste.op', '--reason' => 'teste de confirmacao'];

    $this->artisan('platform:store-suspend', $args)->expectsConfirmation("Suspender a loja {$id}? Usuarios e jobs dela deixam de funcionar.", 'no')->assertExitCode(Command::FAILURE);
    expect(lojaDe($id)->status)->toBe('active')->and(eventosDe($id, 'store_suspended'))->toBe([]);

    $this->artisan('platform:store-suspend', $args)->expectsConfirmation("Suspender a loja {$id}? Usuarios e jobs dela deixam de funcionar.", 'yes')->assertExitCode(Command::SUCCESS);
    expect(lojaDe($id)->status)->toBe('suspended');
});

it('suspender sem terminal interativo e sem --force nao suspende', function () {
    $id = criarLoja(P::nomeUnico());
    $this->artisan('platform:store-suspend', ['id' => $id, '--operator' => 'teste.op', '--reason' => 'sem terminal', '--no-interaction' => true])->assertExitCode(Command::FAILURE);

    expect(lojaDe($id)->status)->toBe('active');
});

it('suspender e reativar repetidos sao seguros: sem segundo evento e sem erro', function () {
    $id = criarLoja(P::nomeUnico());
    $susp = ['id' => $id, '--operator' => 'teste.op', '--reason' => 'motivo qualquer', '--force' => true];
    $this->artisan('platform:store-suspend', $susp)->assertExitCode(Command::SUCCESS);
    $this->artisan('platform:store-suspend', $susp)->expectsOutputToContain('ja estava suspensa')->assertExitCode(Command::SUCCESS);
    expect(eventosDe($id, 'store_suspended'))->toHaveCount(1);

    $this->artisan('platform:store-reactivate', ['id' => $id, '--operator' => 'teste.op'])->expectsOutputToContain('reativada')->assertExitCode(Command::SUCCESS);
    $this->artisan('platform:store-reactivate', ['id' => $id, '--operator' => 'teste.op'])->expectsOutputToContain('ja estava ativa')->assertExitCode(Command::SUCCESS);

    $loja = lojaDe($id);
    expect($loja->status)->toBe('active')->and($loja->suspended_at)->toBeNull()->and($loja->suspended_reason)->toBeNull()
        ->and(eventosDe($id, 'store_reactivated'))->toHaveCount(1);
});

it('loja inexistente: suspender e reativar terminam com erro e sem evento', function () {
    $this->artisan('platform:store-suspend', ['id' => 987654321, '--operator' => 'teste.op', '--reason' => 'nao existe', '--force' => true])->assertExitCode(Command::INVALID);
    $this->artisan('platform:store-reactivate', ['id' => 987654321, '--operator' => 'teste.op'])->assertExitCode(Command::INVALID);

    expect(eventosDe(987654321, 'store_suspended'))->toBe([]);
});

it('listar: mostra id, nome e situacao, respeita --status e grava evento store_listed sem loja', function () {
    $ativa = P::nomeUnico('Lista Ativa');
    $susp = P::nomeUnico('Lista Susp');
    criarLoja($ativa);
    $idS = criarLoja($susp);
    Artisan::call('platform:store-suspend', ['id' => $idS, '--operator' => 'teste.op', '--reason' => 'listagem', '--force' => true]);
    $antes = count(P::eventos(fn ($e) => $e->type === 'store_listed'));

    $this->artisan('platform:store-list', ['--status' => 'suspended', '--operator' => 'teste.op'])
        ->expectsOutputToContain($susp)->doesntExpectOutputToContain($ativa)->assertExitCode(Command::SUCCESS);
    $this->artisan('platform:store-list', ['--operator' => 'teste.op'])->expectsOutputToContain($ativa)->assertExitCode(Command::SUCCESS);
    $this->artisan('platform:store-list', ['--status' => 'xx', '--operator' => 'teste.op'])->assertExitCode(Command::INVALID);

    $novos = array_slice(P::eventos(fn ($e) => $e->type === 'store_listed'), $antes);
    expect($novos)->toHaveCount(2)->and($novos[0]->store_id)->toBeNull()
        ->and(json_decode($novos[0]->context, true))->toEqual(['operator' => 'teste.op', 'filter' => 'suspended', 'count' => json_decode($novos[0]->context, true)['count']]);
});

it('a saida dos comandos nao traz segredo (senha do banco, APP_KEY) nem o motivo da suspensao em listagem', function () {
    $nome = P::nomeUnico();
    $id = criarLoja($nome);
    Artisan::call('platform:store-suspend', ['id' => $id, '--operator' => 'teste.op', '--reason' => 'motivo reservado', '--force' => true]);
    Artisan::call('platform:store-list', ['--operator' => 'teste.op']);
    $saida = Artisan::output();

    expect($saida)->not->toContain((string) config('database.connections.pgsql_owner.password'))->not->toContain((string) config('database.connections.pgsql.password'))
        ->not->toContain((string) config('app.key'))->not->toContain('motivo reservado');
});

it('o evento vai tambem para o log de seguranca em JSON, sem o motivo', function () {
    $id = criarLoja(P::nomeUnico());
    Artisan::call('platform:store-suspend', ['id' => $id, '--operator' => 'teste.op', '--reason' => 'motivo no log', '--force' => true]);

    $conteudo = (string) file_get_contents(glob(str_replace('.log', '', config('logging.channels.security.path')).'*.log')[0] ?? config('logging.channels.security.path'));
    $linhas = array_map(fn ($l) => json_decode($l, true), array_filter(explode("\n", $conteudo)));
    $suspensoes = array_filter($linhas, fn ($l) => $l['message'] === 'store_suspended' && $l['context']['store_id'] === $id);
    expect($suspensoes)->toHaveCount(1)->and($conteudo)->not->toContain('motivo no log');
});

it('o banco recusa loja suspensa sem motivo e suspended_at incoerente', function () {
    $id = criarLoja(P::nomeUnico());
    $conn = PlatformConnection::get();

    expect(fn () => $conn->table('stores')->where('id', $id)->update(['status' => 'suspended', 'suspended_at' => now()->format('c')]))->toThrow(QueryException::class, 'check constraint');
    expect(fn () => $conn->table('stores')->where('id', $id)->update(['suspended_at' => now()->format('c')]))->toThrow(QueryException::class, 'check constraint');
});

it('loja suspensa por comando deixa de aparecer em list_active_store_ids e volta ao reativar', function () {
    $id = criarLoja(P::nomeUnico());
    $ids = fn () => collect(DB::select('select * from app_private.list_active_store_ids() as id'))->pluck('id')->map(fn ($i) => (int) $i)->all();
    expect($ids())->toContain($id);

    Artisan::call('platform:store-suspend', ['id' => $id, '--operator' => 'teste.op', '--reason' => 'efeito no scheduler', '--force' => true]);
    expect($ids())->not->toContain($id);

    Artisan::call('platform:store-reactivate', ['id' => $id, '--operator' => 'teste.op']);
    expect($ids())->toContain($id);
});

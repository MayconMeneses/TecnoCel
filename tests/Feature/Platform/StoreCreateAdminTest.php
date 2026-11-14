<?php

use App\Domain\Identity\Models\User;
use App\Domain\Stores\PlatformConnection;
use Illuminate\Console\Command;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Tests\Support\AuthFixture as A;
use Tests\Support\PlatformFixture as P;

// D-13 / lote 1.5: platform:store-create-admin. Exige a credencial do dono (servico "platform").
beforeEach(function () {
    if (! P::donoDisponivel()) {
        $this->markTestSkipped('NOT_RUN: credencial do dono ausente neste ambiente (rode no servico platform).');
    }
    A::isolarCache();
    $this->withoutMiddleware(PreventRequestForgery::class);
    config(['logging.channels.security.path' => sys_get_temp_dir().'/tecnocel-adm-'.bin2hex(random_bytes(4)).'.log']);
    Log::forgetChannel('security');
});

function novaLojaParaAdmin(): int
{
    $nome = P::nomeUnico('Loja Admin');
    Artisan::call('platform:store-create', ['name' => $nome, '--operator' => 'teste.op']);

    return (int) PlatformConnection::get()->table('stores')->where('name', $nome)->value('id');
}

function emailUnicoAdmin(): string
{
    return 'adm'.bin2hex(random_bytes(5)).'@teste.local';
}

/** @return array{0: int, 1: string} codigo de saida e senha temporaria impressa */
function criarAdmin(int $loja, string $email, string $nome = 'Dona da Loja'): array
{
    $codigo = Artisan::call('platform:store-create-admin', ['store' => $loja, 'name' => $nome, 'email' => $email, '--operator' => 'maycon.m']);
    preg_match('/só agora[^:]*: (\S+)/u', Artisan::output(), $m);

    return [$codigo, $m[1] ?? ''];
}

it('cria o 1o administrador: senha temporaria so na saida, troca obrigatoria, sem MFA e papel administrator', function () {
    $loja = novaLojaParaAdmin();
    $email = emailUnicoAdmin();

    [$codigo, $senha] = criarAdmin($loja, $email);

    expect($codigo)->toBe(Command::SUCCESS)->and($senha)->toHaveLength(16);
    PlatformConnection::context()->run($loja, function () use ($loja, $email, $senha): void {
        $u = PlatformConnection::get()->table('users')->where('email', $email)->first();
        expect($u->store_id)->toBe($loja)->and($u->password_must_change)->toBeTrue()->and($u->status)->toBe('active')
            ->and($u->two_factor_secret)->toBeNull()->and($u->two_factor_confirmed_at)->toBeNull()
            ->and($u->password)->not->toBe($senha)->and(Hash::check($senha, $u->password))->toBeTrue();
        $papeis = PlatformConnection::get()->table('user_roles')->where('user_id', $u->id)->pluck('role')->all();
        expect($papeis)->toBe(['administrator']);
    });
});

it('grava o evento store_admin_created com operador e ids, sem senha nem e-mail, e nada disso vai ao log', function () {
    $loja = novaLojaParaAdmin();
    $email = emailUnicoAdmin();

    [, $senha] = criarAdmin($loja, $email);

    $eventos = P::eventos(fn ($e) => $e->type === 'store_admin_created' && $e->store_id === $loja);
    expect($eventos)->toHaveCount(1);
    $ctx = json_decode($eventos[0]->context, true);
    expect($ctx['operator'])->toBe('maycon.m')->and($ctx['store_id'])->toBe($loja)->and($ctx)->toHaveKey('target_id')
        ->and($eventos[0]->context)->not->toContain($senha)->not->toContain($email);
    $log = implode("\n", array_map(fn ($f) => (string) file_get_contents($f), glob(str_replace('.log', '', config('logging.channels.security.path')).'*.log') ?: []));
    expect($log)->toContain('store_admin_created')->not->toContain($senha)->not->toContain($email);
});

it('a saida nao traz segredo alem da senha temporaria (nem o hash, nem o e-mail, nem a chave da aplicacao)', function () {
    $loja = novaLojaParaAdmin();
    $email = emailUnicoAdmin();
    Artisan::call('platform:store-create-admin', ['store' => $loja, 'name' => 'Dona Nova', 'email' => $email, '--operator' => 'maycon.m']);
    $saida = Artisan::output();

    expect($saida)->not->toContain($email)->not->toContain('$2y$')->not->toContain((string) config('app.key'))
        ->not->toContain((string) config('database.connections.pgsql_owner.password'));
});

it('so cria o 1o administrador: repetir na mesma loja e recusado e nao muda nada', function () {
    $loja = novaLojaParaAdmin();
    criarAdmin($loja, emailUnicoAdmin());

    [$codigo] = criarAdmin($loja, emailUnicoAdmin());

    expect($codigo)->toBe(Command::INVALID);
    PlatformConnection::context()->run($loja, fn () => expect(PlatformConnection::get()->table('users')->where('store_id', $loja)->count())->toBe(1));
    expect(P::eventos(fn ($e) => $e->type === 'store_admin_created' && $e->store_id === $loja))->toHaveCount(1);
});

it('e-mail ja usado em outra loja, loja inexistente, suspensa e entradas invalidas sao recusados', function () {
    $lojaA = novaLojaParaAdmin();
    $lojaB = novaLojaParaAdmin();
    $email = emailUnicoAdmin();
    criarAdmin($lojaA, $email);

    expect(criarAdmin($lojaB, $email)[0])->toBe(Command::INVALID)
        ->and(criarAdmin(987654321, emailUnicoAdmin())[0])->toBe(Command::INVALID)
        ->and(criarAdmin($lojaB, 'sem-arroba')[0])->toBe(Command::INVALID)
        ->and(criarAdmin($lojaB, emailUnicoAdmin(), 'X')[0])->toBe(Command::INVALID);
    expect(Artisan::call('platform:store-create-admin', ['store' => $lojaB, 'name' => 'Sem Operador', 'email' => emailUnicoAdmin()]))->toBe(Command::INVALID)
        ->and(Artisan::call('platform:store-create-admin', ['store' => '1 OR 1=1', 'name' => 'Sql Injection', 'email' => emailUnicoAdmin(), '--operator' => 'teste.op']))->toBe(Command::INVALID);

    Artisan::call('platform:store-suspend', ['id' => $lojaB, '--operator' => 'teste.op', '--reason' => 'teste de admin', '--force' => true]);
    expect(criarAdmin($lojaB, emailUnicoAdmin())[0])->toBe(Command::INVALID);
    PlatformConnection::context()->run($lojaB, fn () => expect(PlatformConnection::get()->table('users')->where('store_id', $lojaB)->count())->toBe(0));
});

it('o administrador criado entra com a senha temporaria e e levado a trocar a senha antes de qualquer outra coisa', function () {
    $loja = novaLojaParaAdmin();
    $email = emailUnicoAdmin();
    [, $senha] = criarAdmin($loja, $email);

    $this->post('/login', ['email' => $email, 'password' => $senha])->assertRedirect();
    expect(auth()->check())->toBeTrue();
    $this->get('/painel')->assertRedirect(route('conta.seguranca'));
    $this->get('/conta/seguranca')->assertRedirect(route('senha.trocar'));
    $this->get('/senha/trocar')->assertOk();
    $this->get('/usuarios')->assertRedirect(route('conta.seguranca'));
    expect(auth()->user())->toBeInstanceOf(User::class);
});

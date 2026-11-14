<?php

use App\Domain\Stores\PlatformConnection;
use Illuminate\Console\Command;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\Support\AuthFixture as A;
use Tests\Support\PlatformFixture as P;

// D-26 / lote 1.6c: platform:user-reset-mfa. Exige a credencial do dono (servico "platform").
beforeEach(function () {
    if (! P::donoDisponivel()) {
        $this->markTestSkipped('NOT_RUN: credencial do dono ausente neste ambiente (rode no servico platform).');
    }
    A::isolarCache();
    $this->withoutMiddleware(PreventRequestForgery::class);
});

function lojaParaMfa(): int
{
    $nome = P::nomeUnico('Loja Mfa');
    Artisan::call('platform:store-create', ['name' => $nome, '--operator' => 'teste.op']);

    return (int) PlatformConnection::get()->table('stores')->where('name', $nome)->value('id');
}

/** Cria administrador ativo com TOTP confirmado (segredo sintetico) e uma sessao gravada. */
function adminComMfa(int $loja, string $email): int
{
    return PlatformConnection::context()->run($loja, function () use ($loja, $email): int {
        $c = PlatformConnection::get();
        $id = (int) $c->table('users')->insertGetId([
            'store_id' => $loja, 'name' => 'Dona Mfa', 'email' => $email, 'password' => Hash::make(A::SENHA), 'status' => 'active',
            'two_factor_secret' => 'SEGREDO-SINTETICO-XYZ', 'two_factor_recovery_codes' => 'CODIGOS-SINTETICOS-XYZ',
            'two_factor_confirmed_at' => PlatformConnection::stamp(), 'remember_token' => 'lembrar-sintetico',
        ]);
        $c->table('user_roles')->insert(['store_id' => $loja, 'user_id' => $id, 'role' => 'administrator']);
        $c->table('sessions')->insert(['id' => 'sess'.bin2hex(random_bytes(8)), 'user_id' => $id, 'payload' => '', 'last_activity' => time()]);

        return $id;
    });
}

function emailMfa(): string
{
    return 'mfa'.bin2hex(random_bytes(5)).'@teste.local';
}

/** @param  array<string, mixed>  $extra */
function reset1(int|string $loja, string $email, array $extra = ['--operator' => 'maycon.m', '--force' => true]): int
{
    return Artisan::call('platform:user-reset-mfa', ['store' => $loja, 'email' => $email] + $extra);
}

function usuarioDoDono(int $loja, string $email): object
{
    return PlatformConnection::context()->run($loja, fn () => PlatformConnection::get()->table('users')->where('email', $email)->first());
}

it('zera o TOTP, os codigos de recuperacao e as sessoes do usuario e grava o evento sem e-mail nem segredo', function () {
    $loja = lojaParaMfa();
    $email = emailMfa();
    $id = adminComMfa($loja, $email);

    expect(reset1($loja, $email))->toBe(Command::SUCCESS);
    $saida = Artisan::output();

    $u = usuarioDoDono($loja, $email);
    expect($u->two_factor_secret)->toBeNull()->and($u->two_factor_recovery_codes)->toBeNull()
        ->and($u->two_factor_confirmed_at)->toBeNull()->and($u->remember_token)->toBeNull();
    expect(PlatformConnection::get()->table('sessions')->where('user_id', $id)->count())->toBe(0);
    $eventos = P::eventos(fn ($e) => $e->type === 'user_mfa_reset_by_operator' && $e->store_id === $loja);
    expect($eventos)->toHaveCount(1)->and($eventos[0]->severity)->toBe('warning');
    $ctx = json_decode($eventos[0]->context, true);
    expect($ctx['operator'])->toBe('maycon.m')->and($ctx['store_id'])->toBe($loja)->and($ctx['target_id'])->toBe($id)
        ->and($eventos[0]->occurred_at)->not->toBeNull()
        ->and($eventos[0]->context)->not->toContain($email)->not->toContain('SEGREDO-SINTETICO');
    expect($saida)->not->toContain($email)->not->toContain('SEGREDO-SINTETICO')->not->toContain('CODIGOS-SINTETICOS')->not->toContain($u->password);
});

it('no proximo acesso o administrador entra mas so alcanca o cadastro do TOTP', function () {
    $loja = lojaParaMfa();
    $email = emailMfa();
    adminComMfa($loja, $email);
    reset1($loja, $email);

    $this->post('/login', ['email' => $email, 'password' => A::SENHA])->assertRedirect();
    expect(auth()->check())->toBeTrue();
    $this->get('/usuarios')->assertRedirect(route('conta.seguranca'));
    $this->get('/painel')->assertRedirect(route('conta.seguranca'));
});

it('recusa usuario inexistente, de outra loja, loja inexistente e entradas invalidas sem gravar evento', function () {
    $lojaA = lojaParaMfa();
    $lojaB = lojaParaMfa();
    $email = emailMfa();
    adminComMfa($lojaA, $email);

    expect(reset1($lojaA, emailMfa()))->toBe(Command::INVALID)
        ->and(reset1($lojaB, $email))->toBe(Command::INVALID)
        ->and(reset1(987654321, $email))->toBe(Command::INVALID)
        ->and(reset1($lojaA, 'sem-arroba'))->toBe(Command::INVALID)
        ->and(reset1('1 OR 1=1', $email))->toBe(Command::INVALID)
        ->and(reset1($lojaA, $email, ['--force' => true]))->toBe(Command::INVALID);
    expect(usuarioDoDono($lojaA, $email)->two_factor_secret)->toBe('SEGREDO-SINTETICO-XYZ');
    expect(P::eventos(fn ($e) => $e->type === 'user_mfa_reset_by_operator' && in_array($e->store_id, [$lojaA, $lojaB], true)))->toBe([]);
});

it('loja suspensa e recusada e nada muda; depois de reativada o comando funciona', function () {
    $loja = lojaParaMfa();
    $email = emailMfa();
    adminComMfa($loja, $email);
    Artisan::call('platform:store-suspend', ['id' => $loja, '--operator' => 'teste.op', '--reason' => 'teste de mfa', '--force' => true]);

    expect(reset1($loja, $email))->toBe(Command::INVALID);
    expect(usuarioDoDono($loja, $email)->two_factor_secret)->toBe('SEGREDO-SINTETICO-XYZ');

    Artisan::call('platform:store-reactivate', ['id' => $loja, '--operator' => 'teste.op']);
    expect(reset1($loja, $email))->toBe(Command::SUCCESS);
});

it('usuario desativado e recusado', function () {
    $loja = lojaParaMfa();
    $email = emailMfa();
    adminComMfa($loja, $email);
    PlatformConnection::context()->run($loja, fn () => PlatformConnection::get()->table('users')->where('email', $email)->update(['status' => 'inactive']));

    expect(reset1($loja, $email))->toBe(Command::INVALID);
    expect(usuarioDoDono($loja, $email)->two_factor_secret)->toBe('SEGREDO-SINTETICO-XYZ');
});

it('exige confirmacao: recusar nao altera nada e sem terminal interativo e sem --force nao executa', function () {
    $loja = lojaParaMfa();
    $email = emailMfa();
    adminComMfa($loja, $email);

    $this->artisan('platform:user-reset-mfa', ['store' => $loja, 'email' => $email, '--operator' => 'maycon.m'])
        ->expectsConfirmation('Redefinir o MFA do usuário indicado na loja '.$loja.'? As sessões dele serão encerradas e ele cadastrará um novo TOTP no próximo acesso.', 'no')
        ->assertExitCode(Command::FAILURE);
    expect(usuarioDoDono($loja, $email)->two_factor_secret)->toBe('SEGREDO-SINTETICO-XYZ');

    expect(Artisan::call('platform:user-reset-mfa', ['store' => $loja, 'email' => $email, '--operator' => 'maycon.m', '--no-interaction' => true]))->toBe(Command::INVALID);
    expect(usuarioDoDono($loja, $email)->two_factor_secret)->toBe('SEGREDO-SINTETICO-XYZ');

    $this->artisan('platform:user-reset-mfa', ['store' => $loja, 'email' => $email, '--operator' => 'maycon.m'])
        ->expectsConfirmation('Redefinir o MFA do usuário indicado na loja '.$loja.'? As sessões dele serão encerradas e ele cadastrará um novo TOTP no próximo acesso.', 'yes')
        ->assertExitCode(Command::SUCCESS);
    expect(usuarioDoDono($loja, $email)->two_factor_secret)->toBeNull();
});

it('--operator e obrigatorio e o comando nao tem rota HTTP', function () {
    $loja = lojaParaMfa();
    $email = emailMfa();
    adminComMfa($loja, $email);

    expect(reset1($loja, $email, ['--force' => true]))->toBe(Command::INVALID);
    foreach (Route::getRoutes()->getRoutes() as $rota) {
        expect($rota->uri())->not->toMatch('/mfa-reset|reset-mfa/i')
            ->and($rota->getActionName())->not->toContain('UserResetMfa')->not->toContain('ResetUserMfaByOperator');
    }
});

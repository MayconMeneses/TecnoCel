<?php

use App\Domain\Identity\Actions\ChangeUserRoles;
use App\Domain\Identity\Actions\CreateUser;
use App\Domain\Identity\Actions\DeactivateUser;
use App\Domain\Identity\Actions\ResetUserMfa;
use App\Domain\Identity\Actions\ResetUserPassword;
use App\Domain\Identity\Actions\UserAdminGuard;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\RecentPasswordRequiredException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\Support\AuthFixture as A;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;

beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

it('criar usuario: senha temporaria so em memoria, troca obrigatoria, papeis e eventos sem segredo', function () {
    $adm = R::usuario([Role::Administrator]);
    $email = 'maria.'.bin2hex(random_bytes(4)).'@teste.local';

    $r = F::em(F::LOJA_A, fn () => app(CreateUser::class)->handle($adm, '  Maria   da Silva ', ucfirst($email), [Role::Attendant, Role::Technician]));

    $gravado = F::em(F::LOJA_A, fn () => User::query()->findOrFail($r->user->id));
    expect($gravado->name)->toBe('Maria da Silva')->and($gravado->email)->toBe($email)
        ->and($gravado->password_must_change)->toBeTrue()->and($gravado->status)->toBe('active')
        ->and($gravado->password)->not->toBe($r->temporaryPassword)->and(Hash::check($r->temporaryPassword, $gravado->password))->toBeTrue()
        ->and(strlen($r->temporaryPassword))->toBe(16)
        ->and(F::em(F::LOJA_A, fn () => array_map(fn ($p) => $p->value, $gravado->roles())))->toEqualCanonicalizing(['attendant', 'technician']);
    $eventos = F::em(F::LOJA_A, fn () => DB::table('security_events')->whereIn('type', ['user_created', 'role_granted'])->where('context->target_id', $r->user->id)->get());
    expect($eventos->where('type', 'user_created'))->toHaveCount(1)->and($eventos->where('type', 'role_granted'))->toHaveCount(2);
    foreach ($eventos as $e) {
        expect($e->context)->not->toContain($r->temporaryPassword)->not->toContain($email);
    }
});

it('criar usuario: e-mail repetido (mesma loja ou outra) vira erro de validacao e nao quebra a transacao', function () {
    $adm = R::usuario([Role::Administrator]);
    $deB = R::usuario([Role::Attendant], F::LOJA_B, mfa: false);
    $mesmaLoja = R::usuario([Role::Attendant], mfa: false);

    F::em(F::LOJA_A, function () use ($adm, $deB, $mesmaLoja): void {
        foreach ([$deB->email, $mesmaLoja->email] as $email) {
            try {
                app(CreateUser::class)->handle($adm, 'Duplicado', $email, [Role::Attendant]);
                $this->fail('deveria recusar');
            } catch (ValidationException $e) {
                expect($e->errors())->toHaveKey('email');
            }
        }
        expect(DB::table('users')->count())->toBeGreaterThan(0);
    });
});

it('criar usuario: valida nome, e-mail e papeis', function () {
    $adm = R::usuario([Role::Administrator]);
    F::em(F::LOJA_A, function () use ($adm): void {
        $criar = fn (string $n, string $e, array $p) => fn () => app(CreateUser::class)->handle($adm, $n, $e, $p);
        expect($criar('A', 'a@b.co', [Role::Attendant]))->toThrow(ValidationException::class)
            ->and($criar('Nome Ok', 'sem-arroba', [Role::Attendant]))->toThrow(ValidationException::class)
            ->and($criar('Nome Ok', 'ok@teste.local', []))->toThrow(ValidationException::class);
    });
});

it('ator sem users.manage, de outra loja ou sem senha recente e recusado', function () {
    $adm = R::usuario([Role::Administrator]);
    $atd = R::usuario([Role::Attendant], mfa: false);
    $alvoB = R::usuario([Role::Technician], F::LOJA_B, mfa: false);

    F::em(F::LOJA_A, function () use ($adm, $atd, $alvoB): void {
        expect(fn () => app(CreateUser::class)->handle($atd, 'Nome Ok', 'x@teste.local', [Role::Attendant]))->toThrow(AuthorizationException::class)
            ->and(fn () => app(DeactivateUser::class)->handle($adm, $alvoB))->toThrow(AuthorizationException::class)
            ->and(fn () => app(ChangeUserRoles::class)->handle($adm, $alvoB, [Role::Administrator]))->toThrow(AuthorizationException::class)
            ->and(fn () => app(ResetUserMfa::class)->handle($adm, $alvoB))->toThrow(AuthorizationException::class)
            ->and(fn () => app(ResetUserPassword::class)->handle($adm, $alvoB))->toThrow(AuthorizationException::class);
        R::senhaVencida();
        expect(fn () => app(CreateUser::class)->handle($adm, 'Nome Ok', 'x@teste.local', [Role::Attendant]))->toThrow(RecentPasswordRequiredException::class);
    });
    F::em(F::LOJA_B, fn () => expect(User::query()->findOrFail($alvoB->id)->roles())->toBe([Role::Technician]));
});

it('trocar papeis: grava a diferenca, gera eventos e derruba so as sessoes do alvo', function () {
    $adm = R::usuario([Role::Administrator]);
    $alvo = R::usuario([Role::Technician], mfa: false);
    $vizinho = R::usuario([Role::Technician], mfa: false);
    [$sAlvo, $sViz] = F::em(F::LOJA_A, fn () => [R::sessaoNoBanco($alvo->id), R::sessaoNoBanco($vizinho->id)]);

    F::em(F::LOJA_A, function () use ($adm, $alvo): void {
        app(ChangeUserRoles::class)->handle($adm, $alvo, [Role::Technician, Role::Attendant]);
        app(ChangeUserRoles::class)->handle($adm, $alvo, [Role::Attendant]);
    });

    F::em(F::LOJA_A, function () use ($alvo, $sAlvo, $sViz): void {
        expect(array_map(fn ($p) => $p->value, User::query()->findOrFail($alvo->id)->roles()))->toBe(['attendant'])
            ->and(R::sessaoExiste($sAlvo))->toBeFalse()->and(R::sessaoExiste($sViz))->toBeTrue()
            ->and(DB::table('security_events')->where('type', 'role_granted')->where('context->target_id', $alvo->id)->count())->toBe(1)
            ->and(DB::table('security_events')->where('type', 'role_revoked')->where('context->target_id', $alvo->id)->count())->toBe(1);
    });
});

it('ninguem altera o proprio papel, desativa a si mesmo nem redefine a propria senha ou MFA', function () {
    $adm = R::usuario([Role::Administrator]);

    F::em(F::LOJA_A, function () use ($adm): void {
        expect(fn () => app(ChangeUserRoles::class)->handle($adm, $adm, [Role::Attendant]))->toThrow(ValidationException::class)
            ->and(fn () => app(DeactivateUser::class)->handle($adm, $adm))->toThrow(ValidationException::class)
            ->and(fn () => app(ResetUserMfa::class)->handle($adm, $adm))->toThrow(ValidationException::class)
            ->and(fn () => app(ResetUserPassword::class)->handle($adm, $adm))->toThrow(ValidationException::class);
        expect(User::query()->findOrFail($adm->id)->status)->toBe('active');
    });
});

it('desativar nao apaga: a linha continua, o usuario perde permissoes e as sessoes caem', function () {
    $adm = R::usuario([Role::Administrator]);
    $alvo = R::usuario([Role::Attendant], mfa: false);
    $antes = F::em(F::LOJA_A, fn () => DB::table('users')->count());
    $sessao = F::em(F::LOJA_A, fn () => R::sessaoNoBanco($alvo->id));

    F::em(F::LOJA_A, fn () => app(DeactivateUser::class)->handle($adm, $alvo));

    F::em(F::LOJA_A, function () use ($alvo, $antes, $sessao): void {
        $depois = User::query()->findOrFail($alvo->id);
        expect(DB::table('users')->count())->toBe($antes)->and($depois->status)->toBe('inactive')
            ->and($depois->hasPermission(Permission::CustomersView))->toBeFalse()
            ->and(R::sessaoExiste($sessao))->toBeFalse()
            ->and(DB::table('security_events')->where('type', 'user_deactivated')->where('context->target_id', $alvo->id)->count())->toBe(1);
    });
});

it('desativar o unico outro administrador e permitido enquanto o ator segue ativo; a guarda age sobre o alvo', function () {
    $ator = R::usuario([Role::Administrator]);
    $alvo = R::usuario([Role::Administrator]);

    F::em(F::LOJA_A, function () use ($ator, $alvo): void {
        app(DeactivateUser::class)->handle($ator, $alvo);
        expect(User::query()->findOrFail($alvo->id)->status)->toBe('inactive');
        // o ator e administrador ativo, entao a guarda aprova remover o alvo e reprova remover o ator (nenhum outro ativo).
        expect(fn () => DB::transaction(function () use ($ator) {
            DB::table('users')->where('id', '!=', $ator->id)->where('status', 'active')->update(['status' => 'inactive']);
            UserAdminGuard::keepsAnAdministrator($ator);
        }))->toThrow(ValidationException::class);
    });
});

it('redefinir MFA por outro administrador limpa o TOTP, derruba sessoes e audita; redefinir senha forca a troca', function () {
    $adm = R::usuario([Role::Administrator]);
    $alvo = R::usuario([Role::Administrator]);
    $sessao = F::em(F::LOJA_A, fn () => R::sessaoNoBanco($alvo->id));

    $nova = F::em(F::LOJA_A, function () use ($adm, $alvo) {
        app(ResetUserMfa::class)->handle($adm, $alvo);

        return app(ResetUserPassword::class)->handle($adm, $alvo);
    });

    $depois = A::recarregar($alvo);
    expect($depois->hasConfirmedTwoFactor())->toBeFalse()->and($depois->two_factor_secret)->toBeNull()
        ->and($depois->password_must_change)->toBeTrue()->and(Hash::check($nova->temporaryPassword, $depois->password))->toBeTrue();
    F::em(F::LOJA_A, function () use ($alvo, $sessao, $nova): void {
        expect(R::sessaoExiste($sessao))->toBeFalse();
        foreach (['user_mfa_reset', 'user_password_reset'] as $tipo) {
            $e = DB::table('security_events')->where('type', $tipo)->where('context->target_id', $alvo->id)->get();
            expect($e)->toHaveCount(1)->and($e[0]->severity)->toBe('warning')->and($e[0]->context)->not->toContain($nova->temporaryPassword);
        }
    });
});

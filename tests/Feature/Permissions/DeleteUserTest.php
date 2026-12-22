<?php

use App\Domain\Identity\Actions\CreateUser;
use App\Domain\Identity\Actions\DeleteUser;
use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Models\User;
use App\Livewire\Identity\Users\Form;
use App\Livewire\Identity\Users\Index;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;

// D-92: o administrador exclui um usuario da loja; o historico continua apontando para a linha.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

it('excluir pela lista: some da tela, perde papeis, senha, 2 fatores e sessoes, e o e-mail fica livre', function () {
    $adm = R::usuario([Role::Administrator]);
    $alvo = R::usuario([Role::Attendant, Role::Technician]);
    [$email, $senha] = [$alvo->email, $alvo->password];
    $sessao = F::em(F::LOJA_A, fn () => R::sessaoNoBanco($alvo->id));

    F::em(F::LOJA_A, function () use ($adm, $alvo, $email, $senha, $sessao): void {
        $this->actingAs($adm);
        Livewire::test(Index::class)->assertSee($email)->call('delete', $alvo->id)->assertHasNoErrors()
            ->assertSee('Usuário excluído')->assertDontSee($email)->assertDontSeeHtml("user-{$alvo->id}\"");

        $depois = User::query()->findOrFail($alvo->id);
        expect($depois->status)->toBe('deleted')->and($depois->name)->toBe($alvo->name)
            ->and($depois->email)->toBe("excluido-{$alvo->id}@excluido.invalid")
            ->and($depois->password)->not->toBe($senha)->and($depois->two_factor_secret)->toBeNull()
            ->and($depois->roles())->toBe([])->and(R::sessaoExiste($sessao))->toBeFalse()
            ->and(DB::table('security_events')->where('type', 'user_deleted')->where('context->target_id', $alvo->id)->where('user_id', $adm->id)->count())->toBe(1);
    });
    expect(DB::selectOne('SELECT count(*) AS n FROM app_private.find_login_by_email(?)', [$email])->n)->toBe(0);

    // O mesmo e-mail pode ser cadastrado de novo.
    F::em(F::LOJA_A, fn () => app(CreateUser::class)->handle($adm, 'Pessoa Nova', $email, [Role::Attendant]));
    expect(DB::selectOne('SELECT count(*) AS n FROM app_private.find_login_by_email(?)', [$email])->n)->toBe(1);
});

it('usuario ja desativado tambem pode ser excluido; o excluido nao abre na edicao', function () {
    $adm = R::usuario([Role::Administrator]);
    $alvo = R::usuario([Role::Attendant], mfa: false, atributos: ['status' => 'inactive']);

    F::em(F::LOJA_A, function () use ($adm, $alvo): void {
        $this->actingAs($adm);
        Livewire::test(Index::class)->call('delete', $alvo->id)->assertHasNoErrors();
        $excluido = User::query()->findOrFail($alvo->id);
        expect($excluido->status)->toBe('deleted');
        Livewire::test(Form::class, ['user' => $excluido])->assertForbidden();
    });
});

it('ninguem exclui a si mesmo, usuario de outra loja, sem permissao, nem o ultimo administrador', function () {
    $adm = R::usuario([Role::Administrator]);
    $outro = R::usuario([Role::Administrator]);
    $atendente = R::usuario([Role::Attendant], mfa: false);
    $deB = R::usuario([Role::Attendant], F::LOJA_B, mfa: false);

    F::em(F::LOJA_A, function () use ($adm, $outro, $atendente, $deB): void {
        expect(fn () => app(DeleteUser::class)->handle($adm, $adm))->toThrow(ValidationException::class, 'excluir a si mesmo')
            ->and(fn () => app(DeleteUser::class)->handle($atendente, $adm))->toThrow(AuthorizationException::class)
            ->and(fn () => app(DeleteUser::class)->handle($adm, $deB))->toThrow(AuthorizationException::class);
        $this->actingAs($adm);
        try {
            Livewire::test(Index::class)->call('delete', $deB->id)->assertDontSee('Usuário excluído');
        } catch (ModelNotFoundException) {
            // 404: o usuario de outra loja nao existe para esta loja (o estado dele e conferido no fim)
        }

        // O ator (removido do quadro de ativos so nesta transacao) deixaria a loja sem administrador.
        expect(fn () => DB::transaction(function () use ($adm, $outro): void {
            DB::table('users')->where('id', '!=', $outro->id)->where('status', 'active')->update(['status' => 'inactive']);
            app(DeleteUser::class)->handle($adm, $outro);
        }))->toThrow(ValidationException::class);
        expect(User::query()->findOrFail($outro->id)->status)->toBe('active');
    });
    F::em(F::LOJA_B, fn () => expect(DB::table('users')->where('id', $deB->id)->value('status'))->toBe('active'));
});

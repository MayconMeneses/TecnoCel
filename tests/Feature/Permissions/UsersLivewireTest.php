<?php

use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Models\User;
use App\Livewire\Identity\Users\Form;
use App\Livewire\Identity\Users\Index;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;

beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

it('criar usuario pela tela mostra a senha temporaria uma unica vez', function () {
    $adm = R::usuario([Role::Administrator]);
    $email = 'novo'.bin2hex(random_bytes(4)).'@teste.local';

    F::em(F::LOJA_A, function () use ($adm, $email): void {
        $this->actingAs($adm);
        $t = Livewire::test(Form::class)->set('name', 'Novo Funcionario')->set('email', $email)->set('roles', ['attendant'])->call('save')->assertHasNoErrors();

        preg_match('/data-senha-temporaria>([^<]+)</', $t->html(), $m);
        expect($m[1] ?? '')->toHaveLength(16);
        $criado = User::query()->where('email', $email)->firstOrFail();
        expect(Hash::check($m[1], $criado->password))->toBeTrue()->and($criado->password_must_change)->toBeTrue();

        $t->call('$refresh');
        expect($t->html())->not->toContain($m[1])->not->toContain('data-senha-temporaria');
    });
});

it('erros de validacao aparecem na tela e nao criam usuario', function () {
    $adm = R::usuario([Role::Administrator]);

    F::em(F::LOJA_A, function () use ($adm): void {
        $this->actingAs($adm);
        Livewire::test(Form::class)->set('name', 'Fulano')->set('email', 'invalido')->set('roles', ['attendant'])->call('save')->assertHasErrors(['email']);
        Livewire::test(Form::class)->set('name', 'Fulano')->set('email', 'ok@teste.local')->set('roles', ['administrator', 'chefe'])->call('save')->assertHasErrors(['roles']);
        Livewire::test(Form::class)->set('name', 'Fulano')->set('email', 'ok@teste.local')->set('roles', [])->call('save')->assertHasErrors(['roles']);
        expect(User::query()->where('email', 'ok@teste.local')->exists())->toBeFalse();
    });
});

it('sem senha recente a acao redireciona para confirmar a senha e nao grava nada', function () {
    $adm = R::usuario([Role::Administrator]);
    R::senhaVencida();

    F::em(F::LOJA_A, function () use ($adm): void {
        $this->actingAs($adm);
        Livewire::test(Form::class)->set('name', 'Fulano Sem Senha')->set('email', 'sem.senha@teste.local')->set('roles', ['attendant'])
            ->call('save')->assertRedirect(route('password.confirm'));
        expect(User::query()->where('email', 'sem.senha@teste.local')->exists())->toBeFalse();
    });
});

it('atendente e tecnico nao montam nenhum dos componentes (403)', function () {
    foreach ([Role::Attendant, Role::Technician] as $papel) {
        $user = R::usuario([$papel], mfa: false);
        F::em(F::LOJA_A, function () use ($user): void {
            $this->actingAs($user);
            Livewire::test(Index::class)->assertForbidden();
            Livewire::test(Form::class)->assertForbidden();
        });
    }
});

it('a lista mostra so a propria loja e desativar id de outra loja nao encontra ninguem', function () {
    $adm = R::usuario([Role::Administrator]);
    $deB = R::usuario([Role::Attendant], F::LOJA_B, mfa: false, atributos: ['name' => 'Estranho B']);

    F::em(F::LOJA_A, function () use ($adm, $deB): void {
        $this->actingAs($adm);
        $t = Livewire::test(Index::class)->assertDontSee('Estranho B');
        try {
            $t->call('deactivate', $deB->id);
        } catch (ModelNotFoundException) {
            // 404: o usuario de outra loja nao existe para esta loja
        }
        $t->assertDontSee('Estranho B');
    });
    F::em(F::LOJA_B, fn () => expect(DB::table('users')->where('id', $deB->id)->value('status'))->toBe('active'));
});

it('desativar pela lista mantem a linha e inativa o usuario', function () {
    $adm = R::usuario([Role::Administrator]);
    $alvo = R::usuario([Role::Attendant], mfa: false);

    F::em(F::LOJA_A, function () use ($adm, $alvo): void {
        $this->actingAs($adm);
        Livewire::test(Index::class)->call('deactivate', $alvo->id)->assertSee('Usuário desativado');
        expect(User::query()->findOrFail($alvo->id)->status)->toBe('inactive');
    });
});

it('editar papeis e redefinir senha pela tela de edicao', function () {
    $adm = R::usuario([Role::Administrator]);
    $alvo = R::usuario([Role::Technician], mfa: false);

    F::em(F::LOJA_A, function () use ($adm, $alvo): void {
        $this->actingAs($adm);
        $t = Livewire::test(Form::class, ['user' => $alvo])->assertSet('roles', ['technician'])->set('roles', ['technician', 'attendant'])->call('save')->assertHasNoErrors();
        expect(count(User::query()->findOrFail($alvo->id)->roles()))->toBe(2);
        $t->call('resetPassword');
        expect($t->html())->toContain('data-senha-temporaria');
        $t->call('resetMfa')->assertSee('redefinida');
    });
});

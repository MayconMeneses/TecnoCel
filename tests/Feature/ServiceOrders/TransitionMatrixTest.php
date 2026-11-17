<?php

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Enums\Role;
use App\Domain\ServiceOrders\Enums\ServiceOrderOutcome;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus;
use App\Domain\ServiceOrders\Enums\ServiceOrderTransition as T;
use App\Domain\ServiceOrders\ServiceOrderTransitions;
use Illuminate\Auth\Access\AuthorizationException;
use Tests\Support\AuthFixture as A;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\TransitionFixture as X;

// PERMISSIONS_MATRIX secao 8 item 5 e 6: a constante de transicoes coincide com o bloco TRANSITION-MATRIX (acao, de, para,
// desfecho, papeis e motivo) e, para cada transicao e papel, o motor concede ou nega como a tabela manda.

/** @return array<string, array{from: list<string>, requires: ?string, to: string, outcome: ?string, roles: list<string>, reason: bool}> */
function matrizDeTransicoes(): array
{
    $texto = (string) file_get_contents(dirname(__DIR__, 3).'/docs/PERMISSIONS_MATRIX.md');
    preg_match('/TRANSITION-MATRIX:BEGIN -->(.*?)<!-- TRANSITION-MATRIX:END/s', $texto, $m);
    $linhas = [];
    foreach (explode("\n", trim($m[1] ?? '')) as $linha) {
        $c = array_map('trim', explode('|', trim($linha, " |\r")));
        if (count($c) !== 8 || ! ctype_digit($c[0])) {
            continue;
        }
        $estados = fn (string $v): array => array_values(array_filter(array_map('trim', explode(',', preg_replace('/\s*\(.*?\)/', '', $v)))));
        $anota = fn (string $v): ?string => preg_match('/\((repaired|not_repaired)\)/', $v, $o) === 1 ? $o[1] : null;
        $roles = [];
        foreach ([[Role::Administrator, $c[4]], [Role::Attendant, $c[5]], [Role::Technician, $c[6]]] as [$papel, $celula]) {
            if ($celula !== '-') {
                $roles[] = $papel->value;
            }
        }
        $linhas[$c[1]] = ['from' => $estados($c[2]), 'requires' => $anota($c[2]), 'to' => $estados($c[3])[0], 'outcome' => $anota($c[3]), 'roles' => $roles, 'reason' => $c[7] === 'S'];
    }

    return $linhas;
}

/**
 * @param  list<Permission>  $permissoes
 * @return list<string> papeis cujas permissoes incluem alguma da regra (derivado do mapa papel-permissoes do codigo)
 */
function papeisDaRegra(array $permissoes): array
{
    $papeis = [];
    foreach (Role::cases() as $papel) {
        if (array_filter($permissoes, fn (Permission $p) => in_array($p, $papel->permissions(), true)) !== []) {
            $papeis[] = $papel->value;
        }
    }

    return $papeis;
}

it('o documento tem as 15 transicoes e a constante cobre exatamente as mesmas acoes', function () {
    $doc = matrizDeTransicoes();

    expect(array_keys($doc))->toHaveCount(15)
        ->and(array_map(fn (T $t) => $t->value, ServiceOrderTransitions::all()))->toEqualCanonicalizing(array_keys($doc));
});

it('cada linha da constante (de, para, desfecho, papeis e motivo) e igual a linha do documento', function () {
    $divergencias = [];
    foreach (matrizDeTransicoes() as $acao => $doc) {
        $regra = ServiceOrderTransitions::for(T::from($acao));
        $codigo = [
            'from' => array_map(fn (ServiceOrderStatus $s) => $s->value, $regra->from),
            'requires' => $regra->requiresOutcome?->value,
            'to' => $regra->to->value,
            'outcome' => $regra->outcome?->value,
            'roles' => papeisDaRegra($regra->permissions),
            'reason' => $regra->reasonRequired,
        ];
        sort($codigo['from']);
        sort($doc['from']);
        sort($codigo['roles']);
        sort($doc['roles']);
        if ($codigo !== $doc) {
            $divergencias[$acao] = ['codigo' => $codigo, 'doc' => $doc];
        }
    }

    expect($divergencias)->toBe([]);
});

it('regras de permissao citam so permissoes do enum e nunca ficam vazias', function () {
    foreach (ServiceOrderTransitions::all() as $acao) {
        $regra = ServiceOrderTransitions::for($acao);
        expect($regra->permissions)->not->toBeEmpty()->and($regra->from)->not->toBeEmpty();
        foreach ($regra->permissions as $p) {
            expect($p)->toBeInstanceOf(Permission::class);
        }
    }
});

it('cada transicao: o papel da tabela passa pela autorizacao e o papel fora dela recebe 403', function () {
    A::isolarCache();
    $usuarios = [
        Role::Administrator->value => X::admin(),
        Role::Attendant->value => R::usuario([Role::Attendant], F::LOJA_A, mfa: false),
        Role::Technician->value => X::tecnico(),
    ];
    $erros = [];
    foreach (matrizDeTransicoes() as $acao => $doc) {
        foreach ($usuarios as $papel => $ator) {
            $os = X::os(F::LOJA_A, $papel === Role::Technician->value ? $ator : null);
            try {
                X::agir($ator, $os, T::from($acao), motivo: 'Motivo de teste');
                $negado = false;
            } catch (AuthorizationException) {
                $negado = true;
            } catch (Throwable) {
                $negado = false; // estado ou pre-condicao: a autorizacao ja tinha passado
            }
            if ($negado === in_array($papel, $doc['roles'], true)) {
                $erros[] = "{$acao}/{$papel}: ".($negado ? 'negado indevidamente' : 'permitido indevidamente');
            }
        }
    }

    expect($erros)->toBe([]);
});

it('desfecho e estado: toda regra que chega a pronto para retirada define o desfecho', function () {
    foreach (ServiceOrderTransitions::all() as $acao) {
        $regra = ServiceOrderTransitions::for($acao);
        if ($regra->to === ServiceOrderStatus::ReadyForPickup) {
            expect($regra->outcome)->toBeInstanceOf(ServiceOrderOutcome::class);
        } else {
            expect($regra->outcome)->toBeNull();
        }
    }
});

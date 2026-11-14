<?php

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Enums\Role;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;

// PERMISSIONS_MATRIX secao 8: o codigo (enums e mapa) precisa coincidir com a tabela entre PERM-MATRIX:BEGIN e END.

/** @return array<string, array{adm: bool, atd: bool, tec: bool, mfa: bool, reauth: bool}> */
function matrizDoDocumento(): array
{
    $texto = (string) file_get_contents(dirname(__DIR__, 3).'/docs/PERMISSIONS_MATRIX.md');
    preg_match('/PERM-MATRIX:BEGIN -->(.*?)<!-- PERM-MATRIX:END/s', $texto, $m);
    $matriz = [];
    foreach (explode("\n", trim($m[1])) as $linha) {
        $c = array_map('trim', explode('|', trim($linha, '| ')));
        if (count($c) === 6 && $c[0] !== 'permissão' && ! str_starts_with($c[0], '---')) {
            $matriz[$c[0]] = ['adm' => $c[1] === 'S', 'atd' => $c[2] === 'S', 'tec' => $c[3] === 'S', 'mfa' => $c[4] === 'S', 'reauth' => $c[5] === 'S'];
        }
    }

    return $matriz;
}

const COLUNA_DO_PAPEL = ['administrator' => 'adm', 'attendant' => 'atd', 'technician' => 'tec'];

it('o documento tem a matriz e o enum Permission tem exatamente os mesmos casos', function () {
    $doc = array_keys(matrizDoDocumento());
    $codigo = array_map(fn (Permission $p) => $p->value, Permission::cases());

    expect($doc)->not->toBeEmpty()->and($codigo)->toEqualCanonicalizing($doc);
});

it('o mapa papel para permissoes do codigo e igual as colunas ADM, ATD e TEC', function () {
    $matriz = matrizDoDocumento();
    foreach (Role::cases() as $papel) {
        $esperado = array_keys(array_filter($matriz, fn (array $l) => $l[COLUNA_DO_PAPEL[$papel->value]]));
        $codigo = array_map(fn (Permission $p) => $p->value, $papel->permissions());

        expect($codigo)->toEqualCanonicalizing($esperado, "papel {$papel->value}");
    }
});

it('as permissoes administrativas (MFA) e as de senha recente (REAUTH) do codigo sao as da tabela', function () {
    $matriz = matrizDoDocumento();
    $mfa = array_keys(array_filter($matriz, fn (array $l) => $l['mfa']));
    $reauth = array_keys(array_filter($matriz, fn (array $l) => $l['reauth']));

    $valores = fn (callable $filtro) => array_values(array_map(fn (Permission $p) => $p->value, array_filter(Permission::cases(), $filtro)));
    $ordenar = function (array $v): array {
        sort($v);

        return $v;
    };

    expect($ordenar($valores(fn (Permission $p) => $p->isAdministrative())))->toBe($ordenar($mfa))
        ->and($ordenar($valores(fn (Permission $p) => $p->requiresRecentPassword())))->toBe($ordenar($reauth));
});

foreach (Role::cases() as $papelDoTeste) {
    it("caso positivo e negativo por permissao para o papel {$papelDoTeste->value} (via Gate, usuario real no banco)", function () use ($papelDoTeste) {
        $matriz = matrizDoDocumento();
        $user = R::usuario([$papelDoTeste]);
        $positivos = 0;
        $negativos = 0;
        $divergencias = [];

        F::em(F::LOJA_A, function () use ($user, $matriz, $papelDoTeste, &$positivos, &$negativos, &$divergencias): void {
            foreach (Permission::cases() as $permissao) {
                $deveTer = $matriz[$permissao->value][COLUNA_DO_PAPEL[$papelDoTeste->value]];
                $tem = $user->can($permissao->value);
                $deveTer ? $positivos++ : $negativos++;
                if ($tem !== $deveTer) {
                    $divergencias[] = $permissao->value;
                }
            }
        });

        expect($divergencias)->toBe([])->and($positivos)->toBeGreaterThan(0);
        if ($papelDoTeste !== Role::Administrator) {
            expect($negativos)->toBeGreaterThan(0);
        }
    });
}

it('a uniao de papeis concede a soma das permissoes e nada alem', function () {
    $user = R::usuario([Role::Attendant, Role::Technician]);
    $esperado = array_unique([...array_map(fn ($p) => $p->value, Role::Attendant->permissions()), ...array_map(fn ($p) => $p->value, Role::Technician->permissions())]);

    $efetivas = F::em(F::LOJA_A, fn () => array_map(fn ($p) => $p->value, $user->permissions()));
    sort($esperado);
    $ordenado = $efetivas;
    sort($ordenado);

    expect($ordenado)->toBe($esperado)
        ->and($efetivas)->toContain('service_order.view_all', 'service_order.view_values', 'diagnosis.record')
        ->and($efetivas)->not->toContain('finance.view', 'users.manage');
});

it('negar por padrao: habilidade inexistente, usuario sem papel e usuario inativo nao recebem nada', function () {
    $semPapel = R::usuario([], mfa: false);
    $inativo = R::usuario([Role::Administrator], atributos: ['status' => 'inactive']);

    F::em(F::LOJA_A, function () use ($semPapel, $inativo): void {
        expect($semPapel->can('users.view'))->toBeFalse()
            ->and($semPapel->can('habilidade.que.nao.existe'))->toBeFalse()
            ->and($inativo->permissions())->toBe([])
            ->and($inativo->can('users.manage'))->toBeFalse();
    });
});

it('so quem tem permissao administrativa efetiva exige MFA', function () {
    $adm = R::usuario([Role::Administrator]);
    $atd = R::usuario([Role::Attendant], mfa: false);
    $tec = R::usuario([Role::Technician], mfa: false);
    $mista = R::usuario([Role::Technician, Role::Administrator]);

    F::em(F::LOJA_A, function () use ($adm, $atd, $tec, $mista): void {
        expect($adm->requiresMfa())->toBeTrue()->and($mista->requiresMfa())->toBeTrue()
            ->and($atd->requiresMfa())->toBeFalse()->and($tec->requiresMfa())->toBeFalse();
    });
});

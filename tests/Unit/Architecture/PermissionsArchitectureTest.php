<?php

// D-19 / PERMISSIONS_MATRIX secao 8 item 7: sem Gate::before, sem bypass em Policy e nenhum codigo apaga usuario.

/** @return array<string, string> */
function fontesPhpDeApp(): array
{
    $raiz = dirname(__DIR__, 3);
    $fontes = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($raiz.'/app', FilesystemIterator::SKIP_DOTS)) as $arquivo) {
        if ($arquivo->getExtension() === 'php') {
            $fontes[str_replace('\\', '/', substr($arquivo->getPathname(), strlen($raiz) + 1))] = (string) file_get_contents($arquivo->getPathname());
        }
    }

    return $fontes;
}

it('nao existe Gate::before nem Gate::after em lugar nenhum de app', function () {
    $achados = array_keys(array_filter(fontesPhpDeApp(), fn (string $c) => preg_match('/Gate::(before|after)\s*\(|->(before|after)\s*\(\s*(fn|function)/', $c) === 1));

    expect($achados)->toBe([]);
});

it('Policies nao tem metodo before e nao citam nome de papel (so Permission)', function () {
    $achados = [];
    foreach (fontesPhpDeApp() as $caminho => $conteudo) {
        if (! str_contains($caminho, '/Policies/')) {
            continue;
        }
        if (preg_match('/function\s+before\s*\(/', $conteudo) === 1 || str_contains($conteudo, 'Role::')) {
            $achados[] = $caminho;
        }
    }

    expect($achados)->toBe([]);
});

it('nenhum codigo da aplicacao apaga usuario (so desativa)', function () {
    $achados = [];
    foreach (fontesPhpDeApp() as $caminho => $conteudo) {
        if (preg_match("/table\('users'\)[^;]*->delete\(|User::[^;]*->delete\(|\\$(user|alvo|u)->delete\(|forceDelete|DELETE\s+FROM\s+users/i", $conteudo) === 1) {
            $achados[] = $caminho;
        }
    }

    expect($achados)->toBe([]);
});

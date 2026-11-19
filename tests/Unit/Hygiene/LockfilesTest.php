<?php

// TM-17 (lote 6.1): as instalacoes saem dos lockfiles versionados; nenhum deles fica no .gitignore.
it('composer.lock e package-lock.json existem, nao estao ignorados e cobrem os pacotes declarados', function () {
    $raiz = dirname(__DIR__, 3);
    $ignorados = array_map('trim', file($raiz.'/.gitignore', FILE_IGNORE_NEW_LINES));
    $composer = json_decode((string) file_get_contents($raiz.'/composer.json'), true);
    $lock = json_decode((string) file_get_contents($raiz.'/composer.lock'), true);
    $npm = json_decode((string) file_get_contents($raiz.'/package.json'), true);
    $npmLock = json_decode((string) file_get_contents($raiz.'/package-lock.json'), true);

    expect(array_intersect(['composer.lock', '/composer.lock', 'package-lock.json', '/package-lock.json'], $ignorados))->toBe([]);

    $travados = array_column([...$lock['packages'], ...$lock['packages-dev']], 'name');
    $declarados = array_filter(array_keys([...$composer['require'], ...($composer['require-dev'] ?? [])]), fn (string $p) => str_contains($p, '/'));
    expect(array_values(array_diff($declarados, $travados)))->toBe([]);

    $npmDeclarados = array_keys([...($npm['dependencies'] ?? []), ...($npm['devDependencies'] ?? [])]);
    $npmTravados = array_map(fn (string $k) => substr($k, strlen('node_modules/')), array_keys($npmLock['packages']));
    expect(array_values(array_diff($npmDeclarados, $npmTravados)))->toBe([]);
});

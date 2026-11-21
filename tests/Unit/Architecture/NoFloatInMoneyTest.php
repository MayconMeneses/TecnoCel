<?php

// FIN-007, D-20, T-01: nenhum float em codigo monetario de Finance e Quotes (AGENTS.md secao 8).

/** @return list<string> */
function violacoesDeFloat(string $diretorio): array
{
    if (! is_dir($diretorio)) {
        return [];
    }
    $achados = [];
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($diretorio, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $arquivo) {
        if ($arquivo->getExtension() !== 'php') {
            continue;
        }
        foreach (token_get_all((string) file_get_contents($arquivo->getPathname())) as $token) {
            if (! is_array($token)) {
                continue;
            }
            $texto = strtolower($token[1]);
            $proibido = match ($token[0]) {
                T_DOUBLE_CAST => true,
                T_STRING, T_NAME_FULLY_QUALIFIED => in_array(ltrim($texto, '\\'), ['float', 'double', 'floatval', 'doubleval', 'round', 'ceil', 'floor', 'number_format', 'fdiv'], true),
                default => $token[0] === T_DNUMBER,
            };
            if ($proibido) {
                $achados[] = $arquivo->getPathname().':'.$token[2].' usa '.$token[1];
            }
        }
    }

    return $achados;
}

it('nao usa float, floatval, round e afins em Finance e Quotes', function (string $dominio) {
    expect(violacoesDeFloat(dirname(__DIR__, 3).'/app/Domain/'.$dominio))->toBe([]);
})->with(['Finance', 'Quotes', 'Stock']);

it('o detector pega float, floatval, round, casts e literais decimais', function () {
    $tmp = sys_get_temp_dir().'/nofloat_'.bin2hex(random_bytes(4));
    mkdir($tmp);
    file_put_contents($tmp.'/Ruim.php', '<?php function f(float $a) { return round(floatval($a) * 1.5) + (float) 2 + (double) 3; }');

    $achados = violacoesDeFloat($tmp);
    unlink($tmp.'/Ruim.php');
    rmdir($tmp);

    expect(count($achados))->toBeGreaterThanOrEqual(6);
});

it('Money e o cast nao usam float', function () {
    expect(violacoesDeFloat(dirname(__DIR__, 3).'/app/Support/Money'))->toBe([]);
});

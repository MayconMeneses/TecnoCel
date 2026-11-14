<?php

// QA-033 / AGENTS.md secao 6: nenhum arquivo de codigo passa de 300 linhas, salvo excecao justificada.
const LIMITE_LINHAS = 300;

/**
 * Excecoes justificadas (caminho relativo => motivo). Manter curta.
 *
 * @return array<string, string>
 */
function excecoesTamanho(): array
{
    return [
        // 'database/migrations/AAAA_xx.php' => 'migration gerada longa, sem logica',
    ];
}

/**
 * Pastas que nao sao codigo do projeto (dependencias e saidas geradas).
 *
 * @return list<string>
 */
function pastasIgnoradas(): array
{
    return ['vendor', 'node_modules', 'storage', 'public/build', 'bootstrap/cache', '.git', '.phpunit.cache'];
}

/** @return list<string> */
function arquivosDeCodigo(string $raiz): array
{
    $achados = [];
    $ignoradas = pastasIgnoradas();
    $it = new RecursiveIteratorIterator(new RecursiveCallbackFilterIterator(
        new RecursiveDirectoryIterator($raiz, FilesystemIterator::SKIP_DOTS),
        function (SplFileInfo $f) use ($raiz, $ignoradas) {
            $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($raiz) + 1));

            return ! in_array($rel, $ignoradas, true);
        }
    ));
    foreach ($it as $f) {
        if ($f->isFile() && in_array($f->getExtension(), ['php', 'js', 'css', 'sh', 'ps1'], true)) {
            $achados[] = str_replace('\\', '/', substr($f->getPathname(), strlen($raiz) + 1));
        }
    }

    return $achados;
}

it('nenhum arquivo de codigo passa de 300 linhas (fora das excecoes justificadas)', function () {
    $raiz = dirname(__DIR__, 3);
    $excecoes = excecoesTamanho();
    $grandes = [];
    foreach (arquivosDeCodigo($raiz) as $rel) {
        $linhas = count(file($raiz.'/'.$rel));
        if ($linhas > LIMITE_LINHAS && ! array_key_exists($rel, $excecoes)) {
            $grandes[] = "$rel ($linhas linhas)";
        }
    }

    expect($grandes)->toBe([]);
});

it('toda excecao de tamanho tem justificativa e aponta para arquivo existente', function () {
    $raiz = dirname(__DIR__, 3);
    foreach (excecoesTamanho() as $rel => $motivo) {
        expect(trim($motivo))->not->toBe('')
            ->and(file_exists($raiz.'/'.$rel))->toBeTrue();
    }
    expect(true)->toBeTrue();
});

it('o detector de tamanho encontra os arquivos de codigo conhecidos', function () {
    expect(arquivosDeCodigo(dirname(__DIR__, 3)))->toContain('routes/web.php', 'bootstrap/app.php');
});

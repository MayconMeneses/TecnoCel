<?php

// D-12 e AGENTS.md secao 2: o nome antigo da loja nao aparece em lugar nenhum do projeto.
// O termo e montado por concatenacao para este arquivo nao conter o proprio termo.
function termoAntigo(): string
{
    return '/'.'super'.'[\\s_-]*'.'cell'.'/i';
}

/** @return list<string> */
function arquivosTexto(string $raiz): array
{
    $ignoradas = ['vendor', 'node_modules', 'storage', '.git', 'public/build', '.phpunit.cache'];
    $binarias = ['png', 'jpg', 'jpeg', 'gif', 'ico', 'webp', 'woff', 'woff2', 'pdf', 'zip', 'sqlite'];
    $achados = [];
    $it = new RecursiveIteratorIterator(new RecursiveCallbackFilterIterator(
        new RecursiveDirectoryIterator($raiz, FilesystemIterator::SKIP_DOTS),
        function (SplFileInfo $f) use ($raiz, $ignoradas) {
            $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($raiz) + 1));

            return ! in_array($rel, $ignoradas, true);
        }
    ));
    foreach ($it as $f) {
        if ($f->isFile() && ! in_array(strtolower($f->getExtension()), $binarias, true)) {
            $achados[] = $f->getPathname();
        }
    }

    return $achados;
}

it('o nome antigo da loja nao aparece em nenhum arquivo versionavel nem nos nomes de arquivo', function () {
    $raiz = dirname(__DIR__, 3);
    $achados = [];
    foreach (arquivosTexto($raiz) as $caminho) {
        $rel = substr($caminho, strlen($raiz) + 1);
        if (preg_match(termoAntigo(), $rel) || preg_match(termoAntigo(), (string) file_get_contents($caminho))) {
            $achados[] = $rel;
        }
    }

    expect($achados)->toBe([]);
});

it('o detector do nome antigo reconhece variantes de grafia', function () {
    $a = 'Super'.'Cell';
    $b = 'super '.'cell';
    $c = 'SUPER_'.'CELL';

    expect(preg_match(termoAntigo(), $a))->toBe(1)
        ->and(preg_match(termoAntigo(), $b))->toBe(1)
        ->and(preg_match(termoAntigo(), $c))->toBe(1)
        ->and(preg_match(termoAntigo(), 'Tecnocel'))->toBe(0);
});

it('arquivos de segredo reais estao no .gitignore (.env nao versionavel)', function () {
    $linhas = array_map('trim', file(dirname(__DIR__, 3).'/.gitignore'));

    expect($linhas)->toContain('.env', '.env.db', '.env.owner', '.env.backup', '/.backup/', '/.backup-ensaio/', '/vendor', '/node_modules');
});

it('os modelos .env.example nao carregam segredo real', function () {
    $raiz = dirname(__DIR__, 3);
    foreach (['.env.example', '.env.db.example', '.env.owner.example', '.env.backup.example'] as $arquivo) {
        foreach (file($raiz.'/'.$arquivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $linha) {
            if (str_starts_with($linha, '#') || ! str_contains($linha, '=')) {
                continue;
            }
            [$chave, $valor] = explode('=', $linha, 2);
            if (preg_match('/(PASSWORD|SECRET|KEY|TOKEN)/', $chave)) {
                expect($valor)->toStartWith('CHANGE_ME_');
            }
        }
    }
    expect(true)->toBeTrue();
});

it('o .dockerignore exclui os arquivos de segredo da imagem', function () {
    $linhas = array_map('trim', file(dirname(__DIR__, 3).'/.dockerignore'));

    expect($linhas)->toContain('.env', '.env.db', '.env.owner', '.env.backup', '.backup', '.backup-ensaio');
});

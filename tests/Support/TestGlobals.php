<?php

namespace Tests\Support;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Funcoes e constantes globais declaradas no topo dos arquivos de teste (EV-5.3). Todos os arquivos vivem no mesmo
 * processo da suite: um nome repetido faz o PHP parar ao carregar o segundo arquivo, antes de qualquer teste rodar.
 * O tests/Pest.php chama duplicates() antes de carregar os testes e para com a lista dos nomes e arquivos.
 */
final class TestGlobals
{
    /** @return array<string, list<string>> "function nome" ou "const NOME" => arquivos (relativos a pasta) */
    public static function declared(string $pasta): array
    {
        $achados = [];
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($pasta, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if (! $f->isFile() || ! str_ends_with($f->getFilename(), 'Test.php')) {
                continue;
            }
            $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($pasta) + 1));
            preg_match_all('/^(function|const)\s+([A-Za-z_][A-Za-z0-9_]*)/m', (string) file_get_contents($f->getPathname()), $m, PREG_SET_ORDER);
            foreach ($m as $d) {
                $achados[$d[1].' '.strtolower($d[2])][] = $rel;
            }
        }

        return $achados;
    }

    /** @return array<string, list<string>> so os nomes declarados em mais de um arquivo */
    public static function duplicates(string $pasta): array
    {
        return array_filter(self::declared($pasta), fn (array $arquivos) => count($arquivos) > 1);
    }
}

<?php

use Illuminate\Support\Facades\Http;
use Tests\Support\TestGlobals;
use Tests\TestCase;

// Nome global repetido entre arquivos de teste derruba o carregamento da suite sem relatorio: parar antes, com a lista.
if (($repetidos = TestGlobals::duplicates(__DIR__)) !== []) {
    fwrite(STDERR, "Funcao ou constante global repetida entre arquivos de teste (renomeie):\n");
    foreach ($repetidos as $nome => $arquivos) {
        fwrite(STDERR, "  $nome: ".implode(', ', $arquivos)."\n");
    }
    exit(1);
}

pest()->extend(TestCase::class)->in('Feature', 'Security');

// Nenhuma chamada HTTP real na suite (D-09): requisicao sem Http::fake falha.
pest()->beforeEach(fn () => Http::preventStrayRequests())->in('Feature', 'Security');

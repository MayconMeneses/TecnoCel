<?php

use Tests\Support\TestGlobals;

// EV-5.3: a checagem que impede a suite de parar sem relatorio roda no tests/Pest.php, antes de carregar os testes.
// Aqui fica a prova de que o detector enxerga as declaracoes e de que, hoje, nenhuma se repete.

it('nenhuma funcao ou constante global se repete entre arquivos de teste', function () {
    expect(array_map(fn (array $a) => implode(', ', $a), TestGlobals::duplicates(dirname(__DIR__, 2))))->toBe([]);
});

it('o detector de globais encontra declaracoes conhecidas', function () {
    expect(TestGlobals::declared(dirname(__DIR__, 2)))->toHaveKeys(['const limite_linhas', 'function excecoestamanho', 'function aprovarorcamentode']);
});

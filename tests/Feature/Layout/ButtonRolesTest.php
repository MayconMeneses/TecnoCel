<?php

use Illuminate\Support\Facades\File;

// D-64: botao por funcao. Toda acao destrutiva (anular, estornar, excluir, arquivar, remover, recusar, revogar,
// encerrar, desativar, redefinir, tirar) usa o estilo "perigo" e pede confirmacao ou abre um formulario antes de gravar.
// Lido direto das telas (o "->" do Blade dentro dos atributos nao fecha a tag): um botao destrutivo novo sem a classe faz este teste falhar.
it('todo botao de acao destrutiva das telas tem o estilo perigo', function () {
    $semPerigo = [];
    $vistos = 0;
    foreach (File::allFiles(resource_path('views')) as $arquivo) {
        $html = $arquivo->getContents();
        preg_match_all('/<button\b((?:->|=>|[^>])*)>\s*(?:<x-icone[^>]*\/>\s*)?(Anular|Estornar|Excluir|Arquivar|Remover|Recusar|Revogar|Encerrar|Desativar|Redefinir|Tirar)\b/u', $html, $achados, PREG_SET_ORDER);
        $vistos += count($achados);
        foreach ($achados as [, $atributos, $verbo]) {
            if (preg_match('/class="[^"]*\bperigo\b/', $atributos) !== 1) {
                $semPerigo[] = $arquivo->getRelativePathname().': '.$verbo;
            }
        }
    }

    expect($vistos)->toBeGreaterThanOrEqual(16)->and($semPerigo)->toBe([]);
});

it('os estilos de cada funcao existem num arquivo so de botoes', function () {
    $css = File::get(resource_path('css/botoes.css'));

    foreach (['.principal {', '.suave {', '.perigo {', '.fantasma {', 'button:disabled', 'button[data-loading]', 'prefers-reduced-motion'] as $regra) {
        expect($css)->toContain($regra);
    }
    expect(File::get(resource_path('css/app.css')))->not->toContain('.perigo {')->toContain("@import './botoes.css';");
});

it('cada tela tem o cabecalho com icone e os botoes de acao levam o icone da funcao', function () {
    $semCabecalho = [];
    foreach (File::allFiles(resource_path('views/livewire')) as $arquivo) {
        if (str_contains($arquivo->getContents(), '<h1')) {
            $semCabecalho[] = $arquivo->getRelativePathname();
        }
    }
    $html = collect(File::allFiles(resource_path('views')))->map->getContents()->implode("\n");
    preg_match_all('/<button\b(?:->|=>|[^>])*>\s*(?:Salvar|Registrar|Cadastrar|Anular|Excluir|Remover|Ler pela câmera)\b/u', $html, $semIcone);

    expect($semCabecalho)->toBe([])->and($semIcone[0])->toBe([])
        ->and(substr_count($html, '<x-icone nome="bloquear" />'))->toBeGreaterThanOrEqual(10);
});

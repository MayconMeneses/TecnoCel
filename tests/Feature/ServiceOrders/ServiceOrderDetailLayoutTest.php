<?php

use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\TransitionFixture as X;

// D-49: detalhe da OS com o essencial no topo (resumo e acoes da etapa) e o resto recolhido em <details>.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

it('ordem da tela: resumo, acoes da etapa e depois os blocos opcionais recolhidos', function () {
    $admin = X::admin();
    $os = X::os(F::LOJA_A);
    C::como($admin);
    $html = $this->get('/ordens/'.$os->public_id)->assertOk()->getContent();

    $pos = fn (string $marca): int|false => strpos($html, $marca);
    expect($pos('data-resumo'))->toBeLessThan($pos('id="titulo-tecnico"'))
        ->and($pos('id="titulo-tecnico"'))->toBeLessThan($pos('data-execution'))
        ->and($pos('data-execution'))->toBeLessThan($pos('data-extra="dados"'));
    foreach (['dados', 'fotos', 'historico'] as $bloco) {
        expect($html)->toMatch('/<details class="mais-detalhes" wire:ignore.self wire:key="extra-'.$bloco.'" data-extra="'.$bloco.'">/');   // fechado: sem "open"
    }
    // Sem orcamento aprovado, os pagamentos ficam recolhidos (nao entre as acoes da etapa).
    expect($pos('data-payments'))->toBeGreaterThan($pos('data-extra="pagamentos"'))
        ->and($pos('data-extra="pagamentos"'))->toBeGreaterThan($pos('data-extra="dados"'));
    expect($pos('id="titulo-fotos"'))->toBeGreaterThan($pos('data-extra="fotos"'))
        ->and($pos('data-timeline'))->toBeGreaterThan($pos('data-extra="historico"'));
});

it('so mostra o bloco da etapa: em conserto some o diagnostico e a troca de tecnico fica recolhida', function () {
    $admin = X::admin();
    $tec = X::tecnico();
    $os = X::levar(X::os(F::LOJA_A, $tec), 'em_conserto', $admin);
    C::como($admin);
    $html = $this->get('/ordens/'.$os->public_id)->assertOk()->getContent();

    expect($html)->not->toContain('id="titulo-diagnostico"')->not->toContain('id="titulo-tecnico"')
        ->toContain('data-extra="tecnico"')->toContain('Diagnóstico:')
        ->and(strpos($html, 'Trocar técnico'))->toBeGreaterThan(strpos($html, 'data-extra="tecnico"'));
});

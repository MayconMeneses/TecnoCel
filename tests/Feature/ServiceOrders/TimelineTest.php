<?php

use App\Domain\ServiceOrders\Enums\ServiceOrderTransition as T;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\RlsFixture as F;
use Tests\Support\TransitionFixture as X;

// OS-009 / DB-008: a linha do tempo no detalhe mostra os eventos somente para leitura, escapados, e so os da propria OS.
beforeEach(fn () => A::isolarCache());

it('o detalhe lista recebimento e eventos em ordem, com ator, de/para e motivo, sem nenhum botao de edicao', function () {
    $admin = X::admin();
    $os = X::levar(X::os(F::LOJA_A, X::tecnico()), 'em_conserto', $admin);
    X::agir($admin, $os, T::MissingPart, motivo: 'Tela esgotada no fornecedor');

    C::como($admin);
    $html = $this->get('/ordens/'.$os->public_id)->assertOk()->getContent();

    expect($html)->toContain('Histórico')->toContain('Recebida')->toContain('Iniciar diagnóstico')
        ->toContain('Em conserto')->toContain('Aguardando peça')->toContain('Motivo: Tela esgotada no fornecedor')
        ->toContain($admin->name);
    expect(strpos($html, 'Iniciar diagnóstico'))->toBeLessThan(strpos($html, 'Peça faltante'));
    // Desde o lote 2.7 o detalhe tem botoes de andamento; o historico em si continua so leitura.
    $inicio = strpos($html, 'data-timeline');
    expect($inicio)->not->toBeFalse();
    $historico = substr($html, (int) $inicio, (int) strpos($html, '</ol>', (int) $inicio) - (int) $inicio);
    expect($historico)->toContain('Motivo: Tela esgotada no fornecedor')->not->toContain('wire:click')->not->toContain('<button')->not->toContain('<form');
    expect($html)->not->toContain('Excluir');
});

it('o motivo e escapado (sem XSS) e o historico de outra OS nao aparece', function () {
    $admin = X::admin();
    $os = X::levar(X::os(F::LOJA_A, X::tecnico()), 'em_conserto', $admin);
    X::agir($admin, $os, T::NewDefect, motivo: '<script>alert(1)</script>');
    $outra = X::levar(X::os(F::LOJA_A, X::tecnico()), 'em_diagnostico', $admin);
    X::agir($admin, $outra, T::Cancel, motivo: 'MOTIVO-EXCLUSIVO-DA-OUTRA');

    C::como($admin);
    $html = $this->get('/ordens/'.$os->public_id)->assertOk()->getContent();

    expect($html)->not->toContain('<script>alert(1)</script>')->toContain('&lt;script&gt;alert(1)&lt;/script&gt;')
        ->not->toContain('MOTIVO-EXCLUSIVO-DA-OUTRA');
    $this->get('/ordens/'.$outra->public_id)->assertOk()->assertSee('MOTIVO-EXCLUSIVO-DA-OUTRA');
});

it('o tecnico atribuido ve o historico da OS dele', function () {
    $tec = X::tecnico();
    $os = X::agir($tec, X::os(F::LOJA_A, $tec), T::StartDiagnosis);

    C::como($tec);
    $this->get('/ordens/'.$os->public_id)->assertOk()->assertSee('Iniciar diagnóstico');
});

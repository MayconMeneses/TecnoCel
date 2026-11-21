<?php

use App\Domain\Reports\Period;
use App\Domain\Reports\ServiceIndicators;
use Tests\Support\AuthFixture as A;
use Tests\Support\ReportFixture as RF;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\TransitionFixture as X;

// D-48 (defeito achado pelo dono na homologacao): OS concluida com orcamento so de pecas sumia de "Servicos
// realizados", porque o indicador so contava itens de tipo "service". Agora entram servicos e pecas, com o tipo.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
    $this->ano = random_int(2200, 2900);
});

afterEach(fn () => $this->travelBack());

it('OS concluida com orcamento so de pecas aparece em servicos realizados, como peca', function () {
    $admin = X::admin();
    $peca = 'tela original '.RF::sufixo();
    $servico = 'troca de bateria '.RF::sufixo();
    $this->travelTo(RF::local("{$this->ano}-04-10 10:00"));
    RF::concluida($admin, $peca, tipo: 'part');
    RF::concluida($admin, $servico);
    $this->travelBack();

    $linhas = F::em(F::LOJA_A, fn () => collect(app(ServiceIndicators::class)->services(Period::month($this->ano, 4)))->keyBy('service'));
    expect($linhas[$peca]['kind'] ?? null)->toBe('part')->and($linhas[$peca]['items'])->toBe(1)
        ->and($linhas[$servico]['kind'] ?? null)->toBe('service');
});

<?php

use App\Domain\Audit\Enums\SecurityEventType;
use App\Domain\Identity\Enums\Role;
use App\Domain\Stock\Models\StockItem;
use Tests\Support\AuthFixture as A;
use Tests\Support\BillingFixture as B;
use Tests\Support\RlsFixture;
use Tests\Support\RoleFixture;
use Tests\Support\StockFixture;
use Tests\Support\SupportFixture as S;

// Fase 5 (D-86): o Suporte entra na loja bloqueada so para ler, mesmo em "alteracao"; a escrita e recusada antes do
// support.logWrite (o Master nao registra o que nao aconteceu).

beforeEach(fn () => A::isolarCache());

it('suporte em alteracao na loja bloqueada: le as OS, a escrita e recusada sem logWrite e sem gravar', function () {
    $loja = S::loja();
    $admin = RoleFixture::usuario([Role::Administrator], $loja['store']);
    $item = StockFixture::item($admin, 5);
    $chamadas = [];
    S::master([
        'support.redeem' => fn () => S::resgate(56),
        'support.checkSession' => fn () => ['active' => true, 'mode' => 'alteracao'],
        'support.logWrite' => fn () => ['accepted' => true],
    ], $chamadas);
    $this->post('/suporte/entrar', ['token' => S::TOKEN, 'cliente' => $loja['client']])->assertRedirect();
    preg_match_all('/wire:snapshot="([^"]+)"/', (string) $this->get('/estoque/'.$item->public_id)->assertOk()->getContent(), $achados);
    $snapshot = collect($achados[1])->map(fn ($x) => html_entity_decode($x, ENT_QUOTES))->first(fn ($x) => json_decode($x, true)['memo']['name'] === 'stock.show');
    B::bloquear($loja['store']);

    $this->get('/ordens')->assertOk()->assertSee('Loja bloqueada por falta de pagamento');
    $this->get('/estoque')->assertRedirect(route('ordens.index'));
    $this->withHeader('X-Livewire', '1')->postJson(route('default-livewire.update'), ['components' => [[
        'snapshot' => $snapshot, 'updates' => ['adjustDelta' => '-1', 'adjustReason' => 'Contagem'], 'calls' => [['path' => '', 'method' => 'adjust', 'params' => []]],
    ]]])->assertForbidden();

    expect(collect($chamadas)->pluck(0)->all())->not->toContain('support.logWrite')
        ->and(RlsFixture::em($loja['store'], fn () => StockItem::query()->findOrFail($item->id)->balance()))->toBe(5)
        ->and(json_decode((string) collect(A::eventos($loja['store'], SecurityEventType::SupportWriteRefused->value))->last()?->context, true))
        ->toMatchArray(['reason' => 'loja_bloqueada']);
});

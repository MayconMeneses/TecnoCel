<?php

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\ReportFixture as RF;
use Tests\Support\RlsFixture as F;
use Tests\Support\ServiceOrderFixture as S;

// TM-15 (lote 6.1): erro 500 nao mostra pilha, classe nem detalhe interno; logs dos fluxos comuns nao levam nome,
// telefone, e-mail nem senha (dados sinteticos).
beforeEach(fn () => A::isolarCache());

it('erro interno responde 500 sem a mensagem da excecao, a classe, a pilha nem caminhos do servidor', function () {
    $segredo = 'detalhe-interno-'.RF::sufixo();
    Route::middleware('web')->get('/_teste/erro-interno', fn () => throw new RuntimeException($segredo));

    $r = $this->get('/_teste/erro-interno');

    $r->assertStatus(500);
    expect(config('app.debug'))->toBeFalse()
        ->and($r->getContent())->not->toContain($segredo)->not->toContain('RuntimeException')
        ->not->toContain(base_path())->not->toContain('vendor/')->not->toContain('#0 ');
});

it('login com senha errada, cadastro de cliente e abertura de OS nao gravam dado pessoal nem senha em log', function () {
    $this->withoutMiddleware(PreventRequestForgery::class);
    $linhas = [];
    Event::listen(MessageLogged::class, function (MessageLogged $e) use (&$linhas): void {
        $linhas[] = $e->message.' '.json_encode($e->context);
    });
    $s = RF::sufixo();
    $user = A::usuario();
    $nome = "Cliente Sigiloso $s";

    $this->post('/login', ['email' => $user->email, 'password' => "senha-errada-$s"]);
    $cliente = C::criar(F::LOJA_A, $nome, '(85) 98877-6655');
    S::criar(F::LOJA_A, [], $cliente);

    $texto = implode("\n", $linhas);
    foreach ([$nome, '98877', '6655', $user->email, "senha-errada-$s"] as $proibido) {
        expect($texto)->not->toContain($proibido);
    }
});

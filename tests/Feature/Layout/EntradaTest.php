<?php

use App\Domain\Identity\Listeners\MarkLoginOpening;
use App\Domain\Identity\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Tests\Support\AuthFixture as A;

// D-90: login, codigo de 2 fatores e troca de senha usam a tela de entrada da marca (imagem em tela inteira e cartao,
// sem a barra do sistema). Depois de entrar, so a primeira tela do sistema mostra a abertura "circuito ligando".
beforeEach(function () {
    A::isolarCache();
    $this->withoutMiddleware(PreventRequestForgery::class);
});

/** @return array<string, mixed> */
function aguardandoCodigo(User $user): array
{
    return ['login.id' => $user->id, 'login.remember' => false, 'tenancy.store_id' => $user->store_id];
}

function telaDeEntrada(string $html): void
{
    expect($html)->toContain('<body class="tela-entrada">')
        ->toContain('class="entrada-marca" src="'.asset('brand/marca-completa.webp').'"')
        ->toContain('alt="'.config('tecnocel.name').', sistema de gestão"')
        ->not->toContain('<header class="topo"')
        ->not->toContain('data-abertura')
        // CSP: nada inline (D-34); o estilo e o script vem do Vite.
        ->and(preg_match('/<script(?![^>]*\bsrc=)[^>]*>/i', $html))->toBe(0)
        ->and(preg_match('/<style\b|\sstyle\s*=/i', $html))->toBe(0);
}

it('login, codigo de 2 fatores e troca de senha usam a tela de entrada da marca', function () {
    telaDeEntrada($this->get('/login')->assertOk()->getContent());

    $comMfa = A::usuario();
    A::ativarMfa($comMfa);
    telaDeEntrada($this->withSession(aguardandoCodigo($comMfa))->get('/two-factor-challenge')->assertOk()->getContent());

    $troca = A::usuario(atributos: ['password_must_change' => true]);
    $this->post('/login', ['email' => $troca->email, 'password' => A::SENHA]);
    $html = $this->get('/senha/trocar')->assertOk()->getContent();
    telaDeEntrada($html);
    expect($html)->toContain('action="'.route('logout').'" class="entrada-sair"');
});

it('sem 2 fatores: a primeira tela depois da senha mostra a abertura uma vez so', function () {
    $user = A::usuario();

    $this->post('/login', ['email' => $user->email, 'password' => A::SENHA])->assertRedirect(route('painel'));
    expect(session(MarkLoginOpening::SESSION_KEY))->toBeTrue();

    $primeira = $this->get('/painel')->assertOk()->getContent();
    expect($primeira)->toContain('<div class="abertura" data-abertura aria-hidden="true">')
        ->toContain('<img class="abertura-marca" src="'.asset('brand/abertura/marca-acesa.webp').'"')
        ->toContain('<link rel="preload" as="image" href="'.asset('brand/abertura/marca-acesa.webp').'"')
        ->toContain('<header class="topo"');
    expect(session()->has(MarkLoginOpening::SESSION_KEY))->toBeFalse();

    $this->get('/painel')->assertOk()->assertDontSeeHtml('data-abertura');
});

it('com 2 fatores: a abertura so vem depois do codigo certo; codigo errado nao abre', function () {
    $user = A::usuario();
    $segredo = A::ativarMfa($user);

    $this->post('/login', ['email' => $user->email, 'password' => A::SENHA])->assertRedirect('/two-factor-challenge');
    expect(session()->has(MarkLoginOpening::SESSION_KEY))->toBeFalse();

    $this->post('/two-factor-challenge', ['code' => '000000'])->assertSessionHasErrors();
    expect(session()->has(MarkLoginOpening::SESSION_KEY))->toBeFalse();
    $this->get('/two-factor-challenge')->assertOk()->assertDontSeeHtml('data-abertura');

    $this->post('/two-factor-challenge', ['code' => A::codigoAtual($segredo)])->assertRedirect('/painel');
    $this->get('/painel')->assertOk()->assertSeeHtml('data-abertura');
    $this->get('/painel')->assertOk()->assertDontSeeHtml('data-abertura');
});

it('na troca obrigatoria de senha a abertura espera a primeira tela do sistema', function () {
    $user = A::usuario(atributos: ['password_must_change' => true]);

    $this->post('/login', ['email' => $user->email, 'password' => A::SENHA]);
    $this->get('/senha/trocar')->assertOk()->assertDontSeeHtml('data-abertura');
    expect(session(MarkLoginOpening::SESSION_KEY))->toBeTrue();
});

it('navegar sem ter acabado de entrar nunca mostra a abertura', function () {
    $user = A::usuario();
    $this->actingAs($user)->withSession(A::sessaoDe($user));

    $this->get('/painel')->assertOk()->assertDontSeeHtml('data-abertura');
});

it('D-103: ja logado, a pagina leva o molde da abertura do aplicativo; login e primeira tela nao', function () {
    $this->get('/login')->assertOk()->assertDontSeeHtml('abertura-app.js');

    $user = A::usuario();
    $this->actingAs($user)->withSession(A::sessaoDe($user));
    $this->get('/painel')->assertOk()->assertSeeHtml('<template id="molde-abertura">')
        ->assertSeeHtml('js/abertura-app.js?v=')->assertDontSeeHtml('data-abertura');

    $this->withSession([MarkLoginOpening::SESSION_KEY => true])->get('/painel')->assertOk()
        ->assertSeeHtml('data-abertura')->assertDontSeeHtml('abertura-app.js');
});

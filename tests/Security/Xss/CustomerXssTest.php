<?php

use App\Domain\Identity\Enums\Role;
use App\Livewire\Customers\Index;
use App\Livewire\Customers\Show;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;

// SEC (XSS): nome e observacoes sao dado do usuario e saem escapados em todas as telas.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

it('nome e observacoes com HTML saem escapados na lista, no detalhe e no formulario de edicao', function () {
    $atendente = R::usuario([Role::Attendant], mfa: false);
    $c = C::criar(F::LOJA_A, '<script>alert(1)</script>Xss'.bin2hex(random_bytes(2)), '(85) 99999-0001', '<img src=x onerror=alert(2)>');
    C::como($atendente);

    foreach (['/clientes', '/clientes/'.$c->public_id, '/clientes/'.$c->public_id.'/editar'] as $url) {
        $html = $this->get($url)->assertOk()->getContent();
        expect($html)->not->toContain('<script>alert(1)')->not->toContain('<img src=x onerror');
    }
    $html = $this->get('/clientes/'.$c->public_id)->getContent();
    expect($html)->toContain('&lt;script&gt;alert(1)&lt;/script&gt;')->toContain('&lt;img src=x onerror=alert(2)&gt;');

    F::em(F::LOJA_A, function () use ($c): void {
        Livewire::test(Show::class, ['customer' => $c])->assertDontSeeHtml('<img src=x onerror');
        Livewire::test(Index::class)->set('search', '<script>')->assertDontSeeHtml('<script>alert(1)');
    });
});

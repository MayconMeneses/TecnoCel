<?php

use Tests\Support\AuthFixture as A;

// D-35: modo claro e escuro. Sem cookie, a pagina segue o sistema (sem data-tema); com "claro" ou "escuro" ja chega no
// tema escolhido, sem piscar; qualquer outro valor e ignorado. O botao da barra existe tambem na tela de login.
beforeEach(fn () => A::isolarCache());

it('sem escolha salva a pagina segue o sistema e o botao oferece o modo escuro', function () {
    $html = $this->get('/login')->assertOk()->getContent();

    expect($html)->toContain('<html lang="pt-BR" >')->not->toContain('data-tema="')
        ->toContain('data-tema-alternar')->toContain('aria-pressed="false" aria-label="Ativar modo escuro"')
        ->toContain('class="icone-lua"')->toContain('class="icone-sol"');
});

it('com o cookie "escuro" a pagina ja chega escura e o botao oferece o modo claro; "claro" tambem vale', function () {
    $escuro = $this->withUnencryptedCookie('tema', 'escuro')->get('/login')->assertOk()->getContent();
    expect($escuro)->toContain('data-tema="escuro"')->toContain('aria-pressed="true" aria-label="Ativar modo claro"');

    $claro = $this->withUnencryptedCookie('tema', 'claro')->get('/login')->assertOk()->getContent();
    expect($claro)->toContain('data-tema="claro"');
});

it('valor estranho no cookie e ignorado e nunca vai para o HTML', function () {
    $html = $this->withUnencryptedCookie('tema', '"><script>x</script>')->get('/login')->assertOk()->getContent();

    expect($html)->not->toContain('data-tema="')->not->toContain('<script>x</script>');
});

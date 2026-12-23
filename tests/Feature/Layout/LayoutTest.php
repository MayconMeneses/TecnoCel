<?php

use App\Domain\Identity\Enums\Role;
use Illuminate\Support\Facades\DB;
use Tests\Support\AuthFixture as A;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;

// REQ-015, REQ-016, REQ-M07, REQ-D01, REQ-D02, QA-D06 (parte servidor): layout unico com nome do produto e da loja.
beforeEach(function () {
    A::isolarCache();
    config(['tecnocel.name' => 'ProdutoTeste', 'tecnocel.version' => '9.9.9']);
});

it('o layout mostra o nome do produto da configuracao, a versao na meta tag e o aviso oculto com so o botao Atualizar agora', function () {
    $html = $this->get('/login')->assertOk()->getContent();

    expect($html)->toContain('<meta name="app-version" content="9.9.9">')
        ->toContain('Nova versão do ProdutoTeste disponível')
        ->toContain('Atualizar agora')
        ->toContain('data-aviso-versao hidden')
        ->toContain('<title>Entrar · ProdutoTeste</title>')
        ->and($html)->not->toContain('<nav id="menu-principal"');
});

it('logado, o cabecalho traz o nome da loja da sessao e o administrador ve Usuarios', function () {
    $nomeDaLoja = (string) F::em(F::LOJA_A, fn () => DB::table('stores')->where('id', F::LOJA_A)->value('name'));
    $adm = R::usuario([Role::Administrator]);

    $comoAdm = $this->withSession(A::sessaoDe($adm))->get('/painel')->assertOk()->getContent();

    // D-102: Estoque tem lugar proprio no menu e o botao Menu recolhe a lista no celular (o CSS o esconde nas outras telas).
    expect($comoAdm)->toContain($nomeDaLoja)->toContain('ProdutoTeste')->toContain('>Usuários</a>')->toContain('aria-current="page"')->toContain('>Sair</button>')
        ->toContain('>Relatórios</a>')->toContain('>Estoque</a>')->toContain('data-menu-toggle aria-controls="menu-principal" aria-expanded="false"');
});

it('sem a permissao users.view o menu nao mostra Usuarios', function () {
    $atendente = R::usuario([Role::Attendant], mfa: false);

    $html = $this->withSession(A::sessaoDe($atendente))->get('/painel')->assertOk()->getContent();

    expect($html)->not->toContain('>Usuários</a>')->toContain('>Segurança da conta</a>');
});

it('usuario com senha temporaria ve so o Sair no menu', function () {
    $user = A::usuario(F::LOJA_A, ['password_must_change' => true]);

    $html = $this->withSession(A::sessaoDe($user))->get('/senha/trocar')->assertOk()->getContent();

    expect($html)->toContain('>Sair</button>')->not->toContain('>Painel</a>')->not->toContain('data-menu-toggle');
});

it('nenhuma view nem classe de aplicacao escreve o nome do produto: ele vem so de config/tecnocel.php', function () {
    $raiz = dirname(__DIR__, 3);
    $achados = [];
    foreach (['resources/views', 'resources/js', 'app'] as $pasta) {
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($raiz.'/'.$pasta, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if ($f->isFile() && preg_match('/\bTecnocel\b/', (string) file_get_contents($f->getPathname()))) {
                $achados[] = substr($f->getPathname(), strlen($raiz) + 1);
            }
        }
    }

    expect($achados)->toBe([]);
});

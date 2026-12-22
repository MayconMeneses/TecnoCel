<?php

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Settings\Actions\UpdateStoreLogo;
use App\Domain\Settings\LogoPrompt;
use App\Domain\Settings\StoreLogo;
use App\Domain\SupportMode\SupportAccess;
use App\Livewire\Settings\LogoOnboarding;
use App\Livewire\Settings\StoreLogoForm;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\BillingFixture as B;
use Tests\Support\CustomerFixture as C;
use Tests\Support\ImageFixture as I;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\SupportFixture as S;

// D-87: no primeiro acesso, o administrador e levado uma vez a "Logo da sua loja"; o logotipo enviado vale no topo do
// sistema e no termo de garantia (cabecalho e marca d'agua, D-60 e D-62).
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

function adminNovo(int $loja = F::LOJA_A): User
{
    return R::usuario([Role::Administrator], $loja, atributos: ['logo_prompt_seen_at' => null]);
}

function semLogo(int $loja = F::LOJA_A): void
{
    Storage::disk(StoreLogo::DISK)->delete(StoreLogo::path($loja));
}

it('primeiro acesso: o painel leva o administrador a "Logo da sua loja", que mostra o formulario e a previa do termo', function () {
    semLogo();
    C::como(adminNovo());

    $this->get('/painel')->assertRedirect(route('loja.primeira-logo'));
    $this->get(route('loja.primeira-logo'))->assertOk()->assertSee('Logo da sua loja')->assertSeeHtml('data-logo-loja')
        ->assertSeeHtml('data-previa-termo')->assertSeeHtml('data-previa-marca')->assertSeeHtml('data-previa-logo')
        ->assertSee('Agora não')->assertSee('Sem logo da loja, o termo sai com a logo do sistema.');
});

it('a loja de apresentacao (logo_prompt_skip_stores, D-91) abre o painel direto; a loja de um cliente no mesmo sistema ve a tela', function () {
    semLogo();
    semLogo(F::LOJA_B);
    config(['tecnocel.logo_prompt_skip_stores' => [F::LOJA_A]]);

    C::como(adminNovo());
    $this->get('/painel')->assertOk();

    C::como(adminNovo(F::LOJA_B));
    $this->get('/painel')->assertRedirect(route('loja.primeira-logo'));
});

it('"Agora nao" marca a pessoa e o painel abre normalmente depois; outro administrador novo ainda ve a tela', function () {
    semLogo();
    $admin = adminNovo();
    $outro = adminNovo();
    C::como($admin);

    F::em(F::LOJA_A, fn () => Livewire::test(LogoOnboarding::class)->call('continuar')->assertRedirect(route('painel')));
    expect(A::recarregar($admin)->logo_prompt_seen_at)->not->toBeNull();
    $this->get('/painel')->assertOk();

    C::como($outro);
    $this->get('/painel')->assertRedirect(route('loja.primeira-logo'));
});

it('enviar a logo na tela do primeiro acesso salva, marca a pessoa e troca "Agora nao" por "Continuar"', function () {
    semLogo();
    $admin = adminNovo();
    C::como($admin);

    F::em(F::LOJA_A, function (): void {
        Livewire::test(StoreLogoForm::class, ['voltar' => 'loja.primeira-logo'])
            ->set('logo', UploadedFile::fake()->createWithContent('logo.png', I::png(300, 120, false)))->call('save')
            ->assertHasNoErrors()->assertSee('Ele aparece no topo do sistema e no termo de garantia')->assertDispatched('logo-alterado');
        Livewire::test(LogoOnboarding::class)->dispatch('logo-alterado')->assertSee('Continuar')->assertDontSee('Agora não');
    });

    expect(StoreLogo::exists(F::LOJA_A))->toBeTrue()->and(A::recarregar($admin)->logo_prompt_seen_at)->not->toBeNull();
    semLogo();
});

it('sem senha recente, o envio pede a senha e volta para a tela do primeiro acesso', function () {
    semLogo();
    C::como(adminNovo());
    session()->forget('auth.password_confirmed_at');

    F::em(F::LOJA_A, fn () => Livewire::test(StoreLogoForm::class, ['voltar' => 'loja.primeira-logo'])
        ->set('logo', UploadedFile::fake()->createWithContent('logo.png', I::png(300, 120, false)))->call('save')
        ->assertRedirect(route('password.confirm')));
    expect(session('url.intended'))->toBe(route('loja.primeira-logo'));
});

it('nunca leva: tecnico, administrador que ja passou, suporte e loja bloqueada (sem vai e volta)', function () {
    $tecnico = R::usuario([Role::Technician], F::LOJA_A, mfa: false, atributos: ['logo_prompt_seen_at' => null]);
    C::como($tecnico);
    $this->get('/painel')->assertOk();

    expect(LogoPrompt::pending(R::usuario([Role::Administrator])))->toBeFalse();

    $suporte = S::loja()['store'];
    $usuarioSuporte = R::usuario([Role::Administrator], $suporte, atributos: ['logo_prompt_seen_at' => null, 'kind' => 'support']);
    // Mesmo com a area "Dados da loja" liberada ao suporte (permissao efetiva), a tela nao e para ele.
    app(SupportAccess::class)->grant([Permission::StoreSettingsManage]);
    expect($usuarioSuporte->isSupport())->toBeTrue()
        ->and(F::em($suporte, fn () => $usuarioSuporte->hasPermission(Permission::StoreSettingsManage)))->toBeTrue()
        ->and(F::em($suporte, fn () => LogoPrompt::pending($usuarioSuporte)))->toBeFalse();
    app()->forgetScopedInstances();

    $bloqueada = S::loja()['store'];
    $adminBloqueado = adminNovo($bloqueada);
    expect(F::em($bloqueada, fn () => LogoPrompt::pending($adminBloqueado)))->toBeTrue();
    B::bloquear($bloqueada);
    expect(F::em($bloqueada, fn () => LogoPrompt::pending($adminBloqueado)))->toBeFalse();
});

it('barra do topo: sem logo da loja fica a do sistema; com ela, a da loja, servida so para a loja da sessao', function () {
    semLogo();
    semLogo(F::LOJA_B);
    $admin = R::usuario([Role::Administrator]);
    $deOutraLoja = R::usuario([Role::Administrator], F::LOJA_B);
    C::como($admin);

    $this->get('/painel')->assertOk()->assertSeeHtml('/brand/logo.')->assertDontSeeHtml('data-logo-loja');
    $this->get(route('loja.logo'))->assertNotFound();

    F::em(F::LOJA_A, fn () => app(UpdateStoreLogo::class)->handle($admin, I::arquivo(I::jpeg(300, 120))));
    $versao = StoreLogo::version(F::LOJA_A);
    $this->get('/painel')->assertOk()->assertSeeHtml('data-logo-loja')
        ->assertSeeHtml(e(route('loja.logo', ['v' => $versao])))->assertDontSeeHtml('/brand/logo.');
    $imagem = $this->get(route('loja.logo'))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
    expect($imagem->getContent())->toBe(StoreLogo::bytes(F::LOJA_A))
        ->and((string) $imagem->headers->get('Cache-Control'))->toContain('private');
    $this->withHeader('If-None-Match', (string) $imagem->headers->get('ETag'))->get(route('loja.logo'))->assertStatus(304);

    // A loja vem da sessao: o administrador da loja B nao recebe a logo da loja A, nem pedindo pelo endereco dela.
    C::como($deOutraLoja);
    $this->get(route('loja.logo', ['v' => $versao]))->assertNotFound();
    $this->get('/painel')->assertOk()->assertDontSeeHtml('data-logo-loja');
    semLogo();
});

it('tela do primeiro acesso so para quem cuida dos dados da loja', function () {
    C::como(R::usuario([Role::Technician], F::LOJA_A, mfa: false, atributos: ['logo_prompt_seen_at' => null]));

    $this->get(route('loja.primeira-logo'))->assertForbidden();
});

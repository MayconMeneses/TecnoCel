<?php

use App\Domain\Customers\Models\Customer;
use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Actions\CreateTrackingLink;
use App\Domain\ServiceOrders\Actions\RevokeTrackingLink;
use App\Domain\ServiceOrders\Enums\ServiceOrderOutcome;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus as Status;
use App\Domain\ServiceOrders\Enums\ServiceOrderTransition as Transicao;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\ServiceOrders\Models\ServiceOrderTrackingLink;
use App\Domain\ServiceOrders\Tracking\TrackingProgress;
use App\Domain\ServiceOrders\Tracking\TrackingToken;
use App\Livewire\ServiceOrders\TrackingLink;
use App\Support\Tenancy\StoreStatusGuard;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\QuoteFixture as Q;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\TransitionFixture as T;

// D-99: link para o cliente acompanhar a OS.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

function linkDaOs(ServiceOrder $os, ?User $ator = null): string
{
    $ator ??= S::atendente($os->store_id);
    $link = F::em($os->store_id, fn () => app(CreateTrackingLink::class)->handle($ator, $os->id));

    return '/acompanhar/'.TrackingToken::make($link->store_id, $link->id);
}

it('o cliente abre sem entrar no sistema e ve a etapa, sem nenhum dado pessoal nem interno', function () {
    $cliente = C::criar(F::LOJA_A, 'Maria Sigilosa', '(85) 98888-7777');
    $os = S::criar(F::LOJA_A, ['imei' => S::IMEI_VALIDO, 'defect' => 'Defeito reservado', 'physical' => 'Risco reservado', 'accessories' => 'Capa reservada'], $cliente);

    $r = $this->get(linkDaOs($os))->assertOk()
        ->assertSee('Recebido')->assertSee($os->protocol())->assertSee('Samsung Galaxy A15')->assertSee('Aparelho recebido')
        ->assertDontSee('Maria')->assertDontSee('98888')->assertDontSee(S::IMEI_VALIDO)->assertDontSee('reservad')->assertDontSee($os->public_id)
        ->assertHeader('Referrer-Policy', 'no-referrer')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    expect($r->headers->get('Cache-Control'))->toContain('no-store')->toContain('private')
        ->and($r->headers->getCookies())->toBe([])
        ->and($r->getContent())->not->toContain('<script')
        ->and((string) $r->headers->get('Content-Security-Policy'))->toContain("default-src 'self'")
        ->and(F::contextoDaConexao())->toBeNull();
});

it('orcamento: rascunho nao aparece; enviado e aprovado aparecem com itens e total; observacao nunca', function () {
    $os = Q::osEmDiagnostico();
    $admin = T::admin();
    $url = linkDaOs($os);
    $rascunho = Q::rascunho($admin, $os, Q::dados(obs: 'Nota interna'));
    $this->get($url)->assertOk()->assertDontSee('Orçamento enviado')->assertDontSee('550,00');

    Q::enviar($admin, $rascunho);
    $this->get($url)->assertOk()->assertSee('Aguardando aprovação')->assertSee('Orçamento enviado')->assertSee('Troca de tela')
        ->assertSee('Bateria')->assertSee('550,00')->assertDontSee('Nota interna');

    // Em revisao: a versao antiga foi substituida e a nova ainda e rascunho.
    Q::revisar($admin, Q::recarregar($rascunho));
    $this->get($url)->assertOk()->assertDontSee('550,00');
});

it('codigo adulterado, inventado, de link inexistente ou com o numero de outra loja da a mesma resposta 404', function () {
    $url = linkDaOs(S::criar());
    $token = substr($url, strlen('/acompanhar/'));
    $ids = TrackingToken::read($token);
    expect($ids)->not->toBeNull();
    $trocar = fn (int $i): string => substr_replace($token, $token[$i] === 'A' ? 'B' : 'A', $i, 1);

    foreach ([$trocar(9), $trocar(20), $trocar(25), str_repeat('A', 43), TrackingToken::make(F::LOJA_A, 999999999), TrackingToken::make(F::LOJA_B, $ids['linkId']), TrackingToken::make(987654321, $ids['linkId'])] as $falso) {
        $this->get('/acompanhar/'.$falso)->assertNotFound()->assertSee('Este link não está disponível');
    }
    $this->get('/acompanhar/curto')->assertNotFound();
    $this->get('/acompanhar/'.$token.'A')->assertNotFound();
});

it('cancelar o link fecha o endereco na hora, guarda quem cancelou, e o link novo tem outro endereco', function () {
    $os = S::criar();
    $ator = S::atendente();
    $antigo = linkDaOs($os, $ator);
    expect(linkDaOs($os, $ator))->toBe($antigo);
    $this->get($antigo)->assertOk();

    F::em(F::LOJA_A, fn () => app(RevokeTrackingLink::class)->handle($ator, $os->id));
    $this->get($antigo)->assertNotFound();
    $novo = linkDaOs($os, $ator);
    expect($novo)->not->toBe($antigo);
    $this->get($novo)->assertOk();
    $this->get($antigo)->assertNotFound();
    F::em(F::LOJA_A, fn () => expect(ServiceOrderTrackingLink::query()->where('service_order_id', $os->id)->whereNotNull('revoked_at')->value('revoked_by_user_id'))->toBe($ator->id));
});

it('depois da entrega abre por 30 dias; ordem encerrada nao ganha link novo', function () {
    $os = T::os(F::LOJA_A, T::tecnico());
    $url = linkDaOs($os);
    T::levar($os, 'entregue');
    $this->get($url)->assertOk()->assertSee('Entregue em')->assertSee('Obrigado pela confiança');
    $this->travel(29)->days();
    $this->get($url)->assertOk();
    $this->travel(2)->days();
    $this->get($url)->assertNotFound();
    $this->travelBack();

    $outra = T::levar(T::os(F::LOJA_A, T::tecnico()), 'entregue');
    expect(fn () => linkDaOs($outra))->toThrow(ValidationException::class);
});

it('ordem cancelada continua abrindo por 30 dias e depois fecha', function () {
    $os = T::os(F::LOJA_A, T::tecnico());
    $url = linkDaOs($os);
    T::agir(T::admin(), $os, Transicao::Cancel, 'Cliente desistiu');
    $this->get($url)->assertOk()->assertSee('Cancelad');
    $this->travel(31)->days();
    F::em(F::LOJA_A, fn () => DB::table('service_orders')->where('id', $os->id)->update(['updated_at' => now()]));
    $this->get($url)->assertNotFound();
    $this->travelBack();
});

it('loja suspensa e cliente excluido fecham o link', function () {
    $os = T::levar(T::os(F::LOJA_A, T::tecnico()), 'em_diagnostico');
    $url = linkDaOs($os);
    $this->get($url)->assertOk();
    $this->mock(StoreStatusGuard::class)->shouldReceive('isActive')->with(F::LOJA_A)->andReturn(false, true);
    $this->get($url)->assertNotFound();
    $this->get($url)->assertOk();
    $this->app->forgetInstance(StoreStatusGuard::class);

    F::em(F::LOJA_A, fn () => Customer::query()->findOrFail($os->customer_id)->forceFill(['name' => 'Cliente excluído', 'anonymized_at' => now()])->save());
    $this->get($url)->assertNotFound();
});

it('a tela da OS cria, mostra o envio pelo WhatsApp do cliente e cancela', function () {
    $os = S::criar(F::LOJA_A, [], C::criar(F::LOJA_A, 'Cliente Link', '(85) 97777-1234'));
    $ator = S::atendente();
    F::em(F::LOJA_A, function () use ($os, $ator): void {
        $this->actingAs($ator);
        Livewire::test(TrackingLink::class, ['orderId' => $os->id])
            ->assertSee('Criar link para o cliente')
            ->call('createLink')->assertHasNoErrors()
            ->assertSee('/acompanhar/')->assertSeeHtml('https://wa.me/5585977771234?text=')->assertSee('Copiar link')
            ->call('revokeLink')->assertSee('Link cancelado')->assertDontSee('/acompanhar/')->assertSee('Criar link para o cliente');
    });
});

it('tecnico nao cria nem ve o link; usuario de outra loja nao alcanca a OS', function () {
    $tec = T::tecnico();
    $os = T::os(F::LOJA_A, $tec);
    expect(fn () => linkDaOs($os, $tec))->toThrow(AuthorizationException::class);
    F::em(F::LOJA_A, function () use ($os, $tec): void {
        $this->actingAs($tec);
        Livewire::test(TrackingLink::class, ['orderId' => $os->id])->assertDontSee('Link para o cliente');
    });
    $deFora = S::atendente(F::LOJA_B);
    F::em(F::LOJA_B, function () use ($os, $deFora): void {
        expect(fn () => app(CreateTrackingLink::class)->handle($deFora, $os->id))->toThrow(ModelNotFoundException::class);
    });
});

it('o banco: um link ativo por OS, sem apagar, sem trocar a OS e invisivel para a outra loja', function () {
    $os = S::criar();
    $ator = S::atendente();
    linkDaOs($os, $ator);
    $linha = ['store_id' => F::LOJA_A, 'service_order_id' => $os->id, 'created_by_user_id' => $ator->id];
    $tabela = fn () => DB::table('service_order_tracking_links')->where('service_order_id', $os->id);
    expect(fn () => F::em(F::LOJA_A, fn () => DB::table('service_order_tracking_links')->insert($linha)))->toThrow(QueryException::class, 'active_unique')
        ->and(fn () => F::em(F::LOJA_A, fn () => $tabela()->delete()))->toThrow(QueryException::class, 'permission denied')
        ->and(fn () => F::em(F::LOJA_A, fn () => $tabela()->update(['service_order_id' => $os->id])))->toThrow(QueryException::class, 'permission denied')
        ->and(F::em(F::LOJA_B, fn () => $tabela()->count()))->toBe(0);
});

it('mais de 60 aberturas por minuto do mesmo endereco de rede sao recusadas', function () {
    for ($i = 0; $i < 60; $i++) {
        $this->get('/acompanhar/'.str_repeat('A', 43))->assertNotFound();
    }
    $this->get('/acompanhar/'.str_repeat('A', 43))->assertTooManyRequests();
});

it('todo status tem frase e etapas coerentes; sem conserto nao mostra a etapa de conserto', function () {
    foreach (Status::cases() as $s) {
        expect(TrackingProgress::message($s, null))->not->toBe('');
        $atuais = array_filter(TrackingProgress::steps($s, null), fn (array $e): bool => $e['state'] === 'current');
        expect($atuais)->toHaveCount(in_array($s, [Status::Delivered, Status::Cancelled], true) ? 0 : 1);
    }
    expect(array_column(TrackingProgress::steps(Status::ReadyForPickup, ServiceOrderOutcome::NotRepaired), 'label'))
        ->toBe(['Aparelho recebido', 'Em diagnóstico', 'Pronto para retirada', 'Entregue']);
});

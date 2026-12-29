<?php

use App\Domain\Identity\Enums\Role;
use App\Domain\Printing\Models\PrintDevice;
use App\Domain\Printing\Models\PrintJob;
use App\Domain\Printing\QueuePrint;
use App\Livewire\Printing\Printers;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\TransitionFixture as X;

// D-114: tela da impressora e o computador que busca os cupons.
beforeEach(fn () => A::isolarCache());
afterEach(function () {
    Carbon::setTestNow();
    F::em(F::LOJA_A, fn () => PrintDevice::query()->update(['archived_at' => now()]));
});

function postoDe(int $loja = F::LOJA_A): PrintDevice
{
    return F::em($loja, function (): PrintDevice {
        $d = (new PrintDevice)->forceFill(['name' => 'Posto '.uniqid(), 'connection' => 'serial', 'charset' => 'plain']);
        $d->save();

        return $d->refresh();
    });
}

it('a tela cadastra, corrige e testa a impressora, e mostra o erro no campo', function () {
    $admin = X::admin();
    $nome = 'Balcão '.uniqid();
    F::em(F::LOJA_A, function () use ($admin, $nome): void {
        $this->actingAs($admin);
        $t = Livewire::test(Printers::class)->assertOk()->set('name', 'x')->call('save')->assertHasErrors('name')
            ->set('name', $nome)->set('autoSales', false)->call('save')->assertHasNoErrors()->assertSee('salva');
        $d = PrintDevice::query()->where('name', $nome)->firstOrFail();
        expect($d->auto_orders)->toBeTrue()->and($d->auto_sales)->toBeFalse();
        $t->call('edit', $d->public_id)->assertSet('autoSales', false)->set('autoSales', true)->call('save')->assertHasNoErrors()
            ->call('test', $d->public_id)->assertSee('Folha de teste na fila');
        expect($d->refresh()->auto_sales)->toBeTrue()->and(PrintJob::query()->where('device_id', $d->id)->where('kind', 'test')->count())->toBe(1);
        $t->set('name', $nome)->call('save')->assertHasErrors('name');
    });
});

it('o tecnico nao abre a tela nem busca cupom', function () {
    $d = postoDe();
    $tec = R::usuario([Role::Technician], mfa: false);
    F::em(F::LOJA_A, function () use ($tec): void {
        $this->actingAs($tec);
        Livewire::test(Printers::class)->assertForbidden();
    });
    $this->withSession(A::sessaoDe($tec))->actingAs($tec)->get('/loja/impressoras')->assertForbidden();
    $this->postJson("/impressao/postos/{$d->public_id}/proximo")->assertForbidden();
});

it('cupom esquecido vence, e computador que parou no meio vira falha, sem reimprimir sozinho', function () {
    $d = postoDe();
    $u = X::admin();
    $teste = fn () => F::em(F::LOJA_A, fn () => QueuePrint::test($d, $u->id));
    $estado = fn (PrintJob $j) => F::em(F::LOJA_A, fn () => PrintJob::query()->findOrFail($j->id)->status);
    $this->withSession(A::sessaoDe($u))->actingAs($u);
    $velho = $teste();
    Carbon::setTestNow(Carbon::now()->addMinutes(16));
    $this->postJson("/impressao/postos/{$d->public_id}/proximo")->assertJson(['cupom' => null]);
    $novo = $teste();
    $this->postJson("/impressao/postos/{$d->public_id}/proximo")->assertJsonPath('cupom.id', $novo->public_id);
    Carbon::setTestNow(Carbon::now()->addMinutes(3));
    $this->postJson("/impressao/postos/{$d->public_id}/proximo")->assertJson(['cupom' => null]);
    expect($estado($velho))->toBe('expired')->and($estado($novo))->toBe('failed');
});

it('impressora e cupom de outra loja respondem 404', function () {
    $b = postoDe(F::LOJA_B);
    $uid = X::admin(F::LOJA_B)->id;
    $j = F::em(F::LOJA_B, fn () => QueuePrint::test($b, $uid));
    $u = X::admin();
    $this->withSession(A::sessaoDe($u))->actingAs($u);
    $this->postJson("/impressao/postos/{$b->public_id}/proximo")->assertNotFound();
    $this->postJson("/impressao/cupons/{$j->public_id}/resultado", ['ok' => true])->assertNotFound();
});

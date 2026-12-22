<?php

use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\ServiceOrders\Models\ServiceOrderAttachment;
use App\Livewire\ServiceOrders\Form;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\ImageFixture as I;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;

// D-98: ate 4 fotos do aparelho recebido, opcionais, ja na abertura da OS.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
    Storage::fake('attachments');
});

/** Formulario preenchido, com as fotos pedidas; $depois recebe o formulario, o cliente e quem abre. */
function aberturaComFotos(int $fotos, callable $depois): void
{
    $ator = S::atendente();
    $cliente = C::criar(F::LOJA_A);
    F::em(F::LOJA_A, function () use ($ator, $cliente, $fotos, $depois): void {
        test()->actingAs($ator);
        $form = Livewire::test(Form::class, ['customer' => $cliente])
            ->set('brand', 'Samsung')->set('model', 'Galaxy A15')->set('reportedDefect', 'Tela trincada');
        for ($i = 1; $i <= $fotos; $i++) {
            $form->set('photo', fotoDeEntrada("f$i.jpg"));
        }
        $depois($form, $cliente->id, $ator);
    });
}

function fotoDeEntrada(string $nome, ?string $bytes = null): UploadedFile
{
    return UploadedFile::fake()->createWithContent($nome, $bytes ?? I::jpeg());
}

it('4 fotos entram com a abertura, como fotos de recebimento, criptografadas e sem sobra temporaria', function () {
    aberturaComFotos(4, function (Testable $form, int $clienteId, User $ator): void {
        $form->assertHasNoErrors()->assertCount('photos', 4)->assertSee('4 de 4 fotos')->assertDontSeeHtml('id="intake-photo"')
            ->call('save')->assertHasNoErrors()->assertRedirect()->assertCount('photos', 0);

        $os = ServiceOrder::query()->where('customer_id', $clienteId)->firstOrFail();
        $anexos = ServiceOrderAttachment::query()->where('service_order_id', $os->id)->get();
        expect($anexos)->toHaveCount(4)
            ->and($anexos->pluck('kind')->unique()->all())->toBe(['intake'])
            ->and($anexos->pluck('uploaded_by_user_id')->unique()->all())->toBe([$ator->id])
            ->and(session('status'))->toContain('aberta. 4 fotos salvas.');
        foreach (Storage::disk('attachments')->allFiles() as $arquivo) {
            expect(substr((string) Storage::disk('attachments')->get($arquivo), 0, 3))->not->toBe("\xFF\xD8\xFF");
        }
    });
});

it('as fotos sao opcionais: sem foto a OS abre igual', function () {
    aberturaComFotos(0, function (Testable $form, int $clienteId): void {
        $form->assertSee('Fotos do aparelho recebido (opcional)')->call('save')->assertHasNoErrors()->assertRedirect();
        expect(ServiceOrder::query()->where('customer_id', $clienteId)->count())->toBe(1)
            ->and(ServiceOrderAttachment::query()->whereRelation('order', 'customer_id', $clienteId)->count())->toBe(0)
            ->and(session('status'))->toEndWith('aberta.');
    });
});

it('a quinta foto e recusada no servidor e as 4 continuam', function () {
    aberturaComFotos(4, function (Testable $form): void {
        $form->set('photo', fotoDeEntrada('quinta.jpg'))->assertHasErrors('photo')->assertSee('no máximo 4 fotos')->assertCount('photos', 4);
    });
});

it('retirar uma foto antes de abrir: ela nao vai para a OS', function () {
    aberturaComFotos(2, function (Testable $form, int $clienteId): void {
        $form->call('removePhoto', 0)->assertCount('photos', 1)->call('removePhoto', 9)->assertCount('photos', 1)->call('save')->assertHasNoErrors();
        $os = ServiceOrder::query()->where('customer_id', $clienteId)->firstOrFail();
        expect(ServiceOrderAttachment::query()->where('service_order_id', $os->id)->count())->toBe(1);
    });
});

it('erro no formulario nao perde as fotos ja escolhidas', function () {
    aberturaComFotos(2, function (Testable $form, int $clienteId): void {
        $form->set('imei', '123456789012345')->call('save')->assertHasErrors('imei')->assertCount('photos', 2);
        $form->set('imei', '')->call('save')->assertRedirect();
        $os = ServiceOrder::query()->where('customer_id', $clienteId)->firstOrFail();
        expect(ServiceOrderAttachment::query()->where('service_order_id', $os->id)->count())->toBe(2);
    });
});

it('arquivo que nao e foto e recusado na hora', function () {
    aberturaComFotos(0, function (Testable $form): void {
        $form->set('photo', UploadedFile::fake()->create('nota.pdf', 10, 'application/pdf'))->assertHasErrors('photo')
            ->assertSee('JPEG, PNG ou WebP')->assertCount('photos', 0);
    });
});

it('foto adulterada so aparece na gravacao: a OS abre, a boa entra e o aviso explica', function () {
    aberturaComFotos(1, function (Testable $form, int $clienteId): void {
        $form->set('photo', fotoDeEntrada('falsa.jpg', 'isto nao e uma foto'))->assertCount('photos', 2)->call('save')->assertRedirect();
        $os = ServiceOrder::query()->where('customer_id', $clienteId)->firstOrFail();
        expect(ServiceOrderAttachment::query()->where('service_order_id', $os->id)->count())->toBe(1)
            ->and(session('status'))->toContain('1 foto salva.')->toContain('A foto 2 não foi salva');
    });
});

it('envio repetido nao duplica as fotos', function () {
    aberturaComFotos(2, function (Testable $form, int $clienteId): void {
        $form->call('save')->set('photo', fotoDeEntrada('outra.jpg'))->call('save');
        $os = ServiceOrder::query()->where('customer_id', $clienteId)->sole();
        expect(ServiceOrderAttachment::query()->where('service_order_id', $os->id)->count())->toBe(2);
    });
});

it('a lista de fotos nao aceita valor vindo do navegador', function () {
    aberturaComFotos(1, fn (Testable $form) => $form->set('photos', []));
})->throws(CannotUpdateLockedPropertyException::class);

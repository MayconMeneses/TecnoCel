<?php

use App\Domain\ServiceOrders\Attachments\AttachmentCipher;
use App\Domain\ServiceOrders\Models\ServiceOrderAttachment;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\ImageFixture as I;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;

// Decisao do dono (2026-11-29): as fotos dos aparelhos ficam criptografadas no disco. O arquivo nao e uma imagem
// legivel; o download (link assinado e Policy) devolve a imagem original; foto antiga e convertida pelo comando.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
    Storage::fake('attachments');
});

it('a foto gravada no disco e cifrada: sem assinatura de JPEG; aberta, bate com o sha256 e o tamanho da tabela', function () {
    $ator = S::atendente();
    $os = S::criar(F::LOJA_A, [], null, $ator);
    $anexo = I::enviar($ator, $os, I::jpeg());
    $disco = (string) Storage::disk('attachments')->get($anexo->storage_key);
    $aberta = AttachmentCipher::open($disco);

    expect($disco)->toStartWith(AttachmentCipher::HEADER)->not->toContain("\xFF\xD8\xFF")
        ->and(substr($aberta, 0, 3))->toBe("\xFF\xD8\xFF")
        ->and(hash('sha256', $aberta))->toBe($anexo->sha256)
        ->and(strlen($aberta))->toBe($anexo->size_bytes);
});

it('o download devolve a imagem original, com o mesmo cabecalho de seguranca', function () {
    $ator = S::atendente();
    $os = S::criar(F::LOJA_A, [], null, $ator);
    $anexo = I::enviar($ator, $os, I::jpeg());

    C::como($ator);
    $resp = $this->get(URL::temporarySignedRoute('anexos.baixar', now()->addMinutes(5), ['attachment' => $anexo->public_id]))->assertOk();

    expect(substr((string) $resp->getContent(), 0, 3))->toBe("\xFF\xD8\xFF")
        ->and(hash('sha256', (string) $resp->getContent()))->toBe($anexo->sha256)
        ->and($resp->headers->get('Content-Type'))->toBe('image/jpeg')
        ->and($resp->headers->get('X-Content-Type-Options'))->toBe('nosniff');
});

it('attachments:encrypt converte a foto antiga, nao mexe no logo, simula sem mudar e repetir nao muda nada', function () {
    $ator = S::atendente();
    $os = S::criar(F::LOJA_A, [], null, $ator);
    $anexo = I::enviar($ator, $os, I::jpeg());
    $disco = Storage::disk('attachments');
    $imagem = AttachmentCipher::open((string) $disco->get($anexo->storage_key));
    $disco->put($anexo->storage_key, $imagem);   // como era antes da decisao: imagem aberta
    $legado = sprintf('stores/%d/os/%d/%s.jpg', $os->store_id, $os->id, Str::uuid());
    $disco->put($legado, $imagem);
    $disco->put('store-logos/1.jpg', $imagem);

    C::como($ator);
    $this->get(URL::temporarySignedRoute('anexos.baixar', now()->addMinutes(5), ['attachment' => $anexo->public_id]))->assertOk();

    $this->artisan('attachments:encrypt', ['--dry-run' => true])->expectsOutputToContain('2 foto(s) sem criptografia')->assertSuccessful();
    expect($disco->get($legado))->toBe($imagem);
    $this->artisan('attachments:encrypt')->expectsOutputToContain('2 foto(s) criptografada(s) agora')->assertSuccessful();
    expect(AttachmentCipher::isSealed((string) $disco->get($legado)))->toBeTrue()
        ->and(AttachmentCipher::open((string) $disco->get($anexo->storage_key)))->toBe($imagem)
        ->and($disco->get('store-logos/1.jpg'))->toBe($imagem);
    $this->artisan('attachments:encrypt')->expectsOutputToContain('0 foto(s) criptografada(s) agora, 2 ja estava(m)')->assertSuccessful();
    expect(F::em(F::LOJA_A, fn () => ServiceOrderAttachment::query()->whereKey($anexo->id)->value('sha256')))->toBe(hash('sha256', $imagem));
});

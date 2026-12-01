<?php

use App\Domain\Identity\Enums\Role;
use App\Domain\ServiceOrders\Actions\RemoveServiceOrderAttachment;
use App\Domain\ServiceOrders\Actions\UploadServiceOrderAttachment;
use App\Domain\ServiceOrders\Attachments\AttachmentCipher;
use App\Domain\ServiceOrders\Models\ServiceOrderAttachment;
use App\Livewire\ServiceOrders\Attachments;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture;
use Tests\Support\ImageFixture as I;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;

// G2-07 (validacao e reprocessamento) e G2-08 (armazenamento): OS-007, SEC-014, SEC-015.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
    Storage::fake('attachments');
});

function totalAnexos(int $osId, int $loja = F::LOJA_A): int
{
    return F::em($loja, fn () => ServiceOrderAttachment::query()->where('service_order_id', $osId)->count());
}

function recusa(callable $envio, string $trecho): void
{
    try {
        $envio();
        throw new RuntimeException('O envio deveria ter sido recusado.');
    } catch (ValidationException $e) {
        expect($e->errors()['photo'][0])->toContain($trecho);
    }
}

it('G2-07: arquivo que nao e imagem, mesmo chamado .jpg, e recusado pela Livewire sem gravar nada', function () {
    $ator = S::atendente();
    $os = S::criar(F::LOJA_A, [], null, $ator);

    F::em(F::LOJA_A, function () use ($ator, $os): void {
        $this->actingAs($ator);
        Livewire::test(Attachments::class, ['orderId' => $os->id])
            ->set('photo', UploadedFile::fake()->createWithContent('foto.jpg', "<?php echo 'oi'; ?> isto nao e uma foto"))
            ->call('save')
            ->assertHasErrors('photo');
    });

    expect(totalAnexos($os->id))->toBe(0)->and(Storage::disk('attachments')->allFiles())->toBe([]);
});

it('G2-07: formato fora da lista (GIF) e recusado', function () {
    $ator = S::atendente();
    $os = S::criar(F::LOJA_A, [], null, $ator);
    $gif = base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7', true);

    recusa(fn () => I::enviar($ator, $os, (string) $gif), 'JPEG, PNG ou WebP');
    expect(totalAnexos($os->id))->toBe(0);
});

it('G2-07: arquivo poliglota (imagem com codigo anexado) e neutralizado pela recodificacao', function () {
    $ator = S::atendente();
    $os = S::criar(F::LOJA_A, [], null, $ator);

    $anexo = I::enviar($ator, $os, I::poliglota());
    // A foto fica criptografada no disco (decisao do dono, 2026-11-29); as regras valem para a imagem aberta.
    $gravado = AttachmentCipher::open((string) Storage::disk('attachments')->get($anexo->storage_key));

    expect($gravado)->not->toContain('<?php')->and($gravado)->not->toContain('SEGREDO-ANEXADO')
        ->and(substr($gravado, 0, 3))->toBe("\xFF\xD8\xFF")
        ->and($anexo->sha256)->toBe(hash('sha256', $gravado))
        ->and($anexo->size_bytes)->toBe(strlen($gravado));
});

it('G2-07: bomba de pixels e recusada antes de decodificar, sem estourar a memoria', function () {
    $ator = S::atendente();
    $os = S::criar(F::LOJA_A, [], null, $ator);

    foreach ([[60000, 60000], [11000, 11000]] as [$w, $h]) {
        $base = memory_get_usage();
        memory_reset_peak_usage();
        recusa(fn () => I::enviar($ator, $os, I::bombaDePixels($w, $h)), 'dimensões grandes demais');
        expect(memory_get_peak_usage() - $base)->toBeLessThan(32 * 1024 * 1024);
    }
    expect(totalAnexos($os->id))->toBe(0)->and(Storage::disk('attachments')->allFiles())->toBe([]);
});

it('G2-07: arquivo acima de 25 MB e recusado; entre 10 e 25 MB passa do limite de tamanho (D-40)', function () {
    $ator = S::atendente();
    $os = S::criar(F::LOJA_A, [], null, $ator);

    recusa(fn () => I::enviar($ator, $os, str_repeat('A', 26214401)), 'até 25 MB');
    // 11 MB de bytes que nao sao imagem: a recusa ja nao e pelo tamanho, e sim pelo tipo.
    recusa(fn () => I::enviar($ator, $os, str_repeat('A', 11534336)), 'JPEG, PNG ou WebP');
});

it('G2-07: EXIF e GPS somem do arquivo salvo e a orientacao EXIF e aplicada antes', function () {
    $ator = S::atendente();
    $os = S::criar(F::LOJA_A, [], null, $ator);
    $original = I::jpegComExif(6, 40, 20);
    expect($original)->toContain(I::MARCADOR_GPS);

    $anexo = I::enviar($ator, $os, $original);
    // A foto fica criptografada no disco (decisao do dono, 2026-11-29); as regras valem para a imagem aberta.
    $gravado = AttachmentCipher::open((string) Storage::disk('attachments')->get($anexo->storage_key));

    expect($gravado)->not->toContain(I::MARCADOR_GPS)->and($gravado)->not->toContain('Exif')
        ->and([$anexo->width, $anexo->height])->toBe([20, 40]);
    $caminho = I::arquivo($gravado);
    expect(@exif_read_data($caminho)['Orientation'] ?? null)->toBeNull();
    unlink($caminho);
});

it('G2-08: caminho sorteado stores/{loja}/os/{os}/{uuid}.jpg, sem o nome original; PNG com transparencia vira JPEG', function () {
    $ator = S::atendente();
    $os = S::criar(F::LOJA_A, [], null, $ator);

    $anexo = I::enviar($ator, $os, I::png());

    expect($anexo->storage_key)->toMatch('#^stores/'.F::LOJA_A.'/os/'.$os->id.'/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\.jpg$#')
        ->and($anexo->mime_type)->toBe('image/jpeg')
        ->and($anexo->kind)->toBe('intake')
        ->and(Storage::disk('attachments')->exists($anexo->storage_key))->toBeTrue();
});

it('G2-08: o nome original nunca vira caminho nem fica gravado (Livewire)', function () {
    $ator = S::atendente();
    $os = S::criar(F::LOJA_A, [], null, $ator);

    F::em(F::LOJA_A, function () use ($ator, $os): void {
        $this->actingAs($ator);
        Livewire::test(Attachments::class, ['orderId' => $os->id])
            ->set('photo', UploadedFile::fake()->createWithContent('..%2F..%2Fevil-<script>.jpg', I::jpeg()))
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Foto anexada.');
    });

    $arquivos = Storage::disk('attachments')->allFiles();
    expect($arquivos)->toHaveCount(1)->and($arquivos[0])->not->toContain('evil')
        ->and(DB::table('service_order_attachments')->where('storage_key', 'like', '%evil%')->count())->toBe(0);
});

it('imagem grande e reduzida para 2048 px no maior lado', function () {
    $ator = S::atendente();
    $os = S::criar(F::LOJA_A, [], null, $ator);

    $anexo = I::enviar($ator, $os, I::jpeg(4000, 3000));

    expect([$anexo->width, $anexo->height])->toBe([2048, 1536]);
});

it('limite de 12 fotos ativas por OS; remover libera vaga', function () {
    $ator = S::atendente();
    $os = S::criar(F::LOJA_A, [], null, $ator);
    for ($i = 0; $i < 12; $i++) {
        $ultima = I::enviar($ator, $os, I::jpeg(8, 8));
    }

    recusa(fn () => I::enviar($ator, $os, I::jpeg(8, 8)), 'já tem 12 fotos');

    F::em(F::LOJA_A, fn () => app(RemoveServiceOrderAttachment::class)->handle($ator, $ultima->id, 'Foto desfocada'));
    expect(I::enviar($ator, $os, I::jpeg(8, 8)))->toBeInstanceOf(ServiceOrderAttachment::class);
});

it('grava os eventos attachment_added e attachment_removed com ator e motivo', function () {
    $ator = S::atendente();
    $os = S::criar(F::LOJA_A, [], null, $ator);
    $anexo = I::enviar($ator, $os, I::jpeg());
    F::em(F::LOJA_A, fn () => app(RemoveServiceOrderAttachment::class)->handle($ator, $anexo->id, 'Foto errada'));

    $eventos = F::em(F::LOJA_A, fn () => DB::table('service_order_events')->where('service_order_id', $os->id)->whereIn('type', ['attachment_added', 'attachment_removed'])->orderBy('id')->get());
    $linha = F::em(F::LOJA_A, fn () => DB::table('service_order_attachments')->where('id', $anexo->id)->first());

    expect($eventos->pluck('type')->all())->toBe(['attachment_added', 'attachment_removed'])
        ->and($eventos->pluck('actor_user_id')->unique()->all())->toBe([$ator->id])
        ->and($eventos[1]->reason)->toBe('Foto errada')
        ->and($linha->deleted_at)->not->toBeNull()->and($linha->deleted_reason)->toBe('Foto errada')->and($linha->deleted_by_user_id)->toBe($ator->id);
});

it('remocao exige motivo e nao repete em foto ja removida', function () {
    $ator = S::atendente();
    $os = S::criar(F::LOJA_A, [], null, $ator);
    $anexo = I::enviar($ator, $os, I::jpeg());

    expect(fn () => F::em(F::LOJA_A, fn () => app(RemoveServiceOrderAttachment::class)->handle($ator, $anexo->id, '   ')))->toThrow(ValidationException::class);
    F::em(F::LOJA_A, fn () => app(RemoveServiceOrderAttachment::class)->handle($ator, $anexo->id, 'Duplicada'));
    expect(fn () => F::em(F::LOJA_A, fn () => app(RemoveServiceOrderAttachment::class)->handle($ator, $anexo->id, 'De novo')))
        ->toThrow(ModelNotFoundException::class);
});

it('matriz: administrador e atendente anexam; tecnico so em OS atribuida a ele', function () {
    $os = S::criar(F::LOJA_A);
    $tec = R::usuario([Role::Technician], F::LOJA_A, mfa: false);

    foreach ([Role::Administrator, Role::Attendant] as $papel) {
        expect(I::enviar(R::usuario([$papel]), $os, I::jpeg(8, 8)))->toBeInstanceOf(ServiceOrderAttachment::class);
    }
    expect(fn () => I::enviar($tec, $os, I::jpeg(8, 8)))->toThrow(AuthorizationException::class);
    S::atribuir($os, $tec);
    expect(I::enviar($tec, $os, I::jpeg(8, 8)))->toBeInstanceOf(ServiceOrderAttachment::class);
});

it('usuario sem papel nao anexa; OS de outra loja responde 404 (modelo nao encontrado)', function () {
    $os = S::criar(F::LOJA_A);
    $osB = S::criar(F::LOJA_B);
    $semPapel = R::usuario([], F::LOJA_A, mfa: false);

    expect(fn () => I::enviar($semPapel, $os, I::jpeg(8, 8)))->toThrow(AuthorizationException::class);
    $atendente = S::atendente();
    $arquivo = I::arquivo(I::jpeg());
    expect(fn () => F::em(F::LOJA_A, fn () => app(UploadServiceOrderAttachment::class)->handle($atendente, $osB->id, $arquivo)))
        ->toThrow(ModelNotFoundException::class);
    expect(totalAnexos($osB->id, F::LOJA_B))->toBe(0);
});

it('o detalhe da OS mostra a area de fotos e a miniatura com link assinado e texto alternativo', function () {
    $ator = S::atendente();
    $os = S::criar(F::LOJA_A, [], null, $ator);
    I::enviar($ator, $os, I::jpeg());

    CustomerFixture::como($ator);
    $html = $this->get('/ordens/'.$os->public_id)->assertOk()->assertSee('Fotos do aparelho')->getContent();

    expect($html)->toContain('data-photos')->toMatch('#<img class="miniatura" src="[^"]*/anexos/[0-9a-f-]{36}\?[^"]*signature=#')
        ->and($html)->toContain('alt="Foto 1 do aparelho');
});

it('D-40: foto de celular de 50 MP (8160 x 6120) e aceita e guardada reduzida', function () {
    ini_set('memory_limit', '1536M');   // so para gerar a foto de teste neste processo; o envio usa o limite do sistema
    $ator = S::atendente();
    $os = S::criar(F::LOJA_A, [], null, $ator);

    $anexo = I::enviar($ator, $os, I::jpeg(8160, 6120));

    expect([$anexo->width, $anexo->height])->toBe([2048, 1536]);
});

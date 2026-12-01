<?php

use App\Domain\Identity\Enums\Role;
use App\Domain\ServiceOrders\Actions\RemoveServiceOrderAttachment;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\ImageFixture as I;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;

// SEC-015, G2-08: download so por rota autenticada, link assinado de 5 min e Policy; registro em security_events.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
    Storage::fake('attachments');
});

function linkDe(object $anexo, int $minutos = 5): string
{
    return URL::temporarySignedRoute('anexos.baixar', now()->addMinutes($minutos), ['attachment' => $anexo->public_id]);
}

/**
 * Downloads registrados desta foto (a tabela acumula eventos de outros testes).
 *
 * @return list<object>
 */
function baixados(object $anexo, int $loja = F::LOJA_A): array
{
    return array_values(array_filter(
        A::eventos($loja, 'attachment_downloaded'),
        fn ($e) => (int) (json_decode((string) $e->context, true)['attachment_id'] ?? 0) === $anexo->id,
    ));
}

it('baixa a foto da propria loja com Cache-Control private, no-store, JPEG e sem sniffing', function () {
    $ator = S::atendente();
    $os = S::criar(F::LOJA_A, [], null, $ator);
    $anexo = I::enviar($ator, $os, I::jpeg());

    C::como($ator);
    $resp = $this->get(linkDe($anexo))->assertOk();

    expect($resp->headers->get('Cache-Control'))->toContain('private')->toContain('no-store')
        ->and($resp->headers->get('Content-Type'))->toBe('image/jpeg')
        ->and($resp->headers->get('X-Content-Type-Options'))->toBe('nosniff')
        // A foto fica criptografada no disco (decisao do dono, 2026-11-29); o download devolve a imagem original.
        ->and(hash('sha256', (string) $resp->getContent()))->toBe($anexo->sha256);
});

it('G2-08: cada download grava security_events com o usuario e sem dado pessoal', function () {
    $ator = S::atendente();
    $os = S::criar(F::LOJA_A, [], null, $ator);
    $anexo = I::enviar($ator, $os, I::jpeg());

    C::como($ator);
    $this->get(linkDe($anexo))->assertOk();
    $this->get(linkDe($anexo))->assertOk();

    $eventos = baixados($anexo);
    expect($eventos)->toHaveCount(2)
        ->and((int) $eventos[0]->user_id)->toBe($ator->id)
        ->and(json_decode((string) $eventos[0]->context, true))->toBe(['attachment_id' => $anexo->id, 'service_order_id' => $os->id]);
});

it('anexo de outra loja responde 404 mesmo com link assinado valido', function () {
    $ator = S::atendente(F::LOJA_A);
    $osB = S::criar(F::LOJA_B);
    $anexoB = I::enviar(S::atendente(F::LOJA_B), $osB, I::jpeg());

    C::como($ator);
    $this->get(linkDe($anexoB))->assertNotFound();
    expect(baixados($anexoB, F::LOJA_B))->toBe([]);
});

it('link vencido, adulterado ou sem assinatura responde 403', function () {
    $ator = S::atendente();
    $os = S::criar(F::LOJA_A, [], null, $ator);
    $anexo = I::enviar($ator, $os, I::jpeg());
    $outro = I::enviar($ator, $os, I::jpeg());
    $valido = linkDe($anexo);

    C::como($ator);
    $this->get($valido)->assertOk();
    $this->get(preg_replace('/signature=[0-9a-f]{64}/', 'signature='.str_repeat('0', 64), $valido))->assertForbidden();
    $this->get(str_replace($anexo->public_id, $outro->public_id, $valido))->assertForbidden();
    $this->get(preg_replace('/expires=\d+/', 'expires='.(time() + 99999), $valido))->assertForbidden();
    $this->get('/anexos/'.$anexo->public_id)->assertForbidden();

    $this->travel(6)->minutes();
    $this->get($valido)->assertForbidden();
    $this->travelBack();
});

it('link assinado sem sessao nao entrega a foto (vai para o login)', function () {
    $ator = S::atendente();
    $os = S::criar(F::LOJA_A, [], null, $ator);
    $anexo = I::enviar($ator, $os, I::jpeg());

    $this->get(linkDe($anexo))->assertRedirect();
    expect(baixados($anexo))->toBe([]);
});

it('tecnico baixa so foto de OS atribuida a ele; sem papel nao baixa', function () {
    $ator = S::atendente();
    $os = S::criar(F::LOJA_A, [], null, $ator);
    $anexo = I::enviar($ator, $os, I::jpeg());
    $tec = R::usuario([Role::Technician], F::LOJA_A, mfa: false);

    C::como($tec);
    $this->get(linkDe($anexo))->assertForbidden();
    S::atribuir($os, $tec);
    $this->get(linkDe($anexo))->assertOk();

    C::como(R::usuario([], F::LOJA_A, mfa: false));
    $this->get(linkDe($anexo))->assertForbidden();
});

it('foto removida deixa de ser servida (404)', function () {
    $ator = S::atendente();
    $os = S::criar(F::LOJA_A, [], null, $ator);
    $anexo = I::enviar($ator, $os, I::jpeg());
    F::em(F::LOJA_A, fn () => app(RemoveServiceOrderAttachment::class)->handle($ator, $anexo->id, 'Foto errada'));

    C::como($ator);
    $this->get(linkDe($anexo))->assertNotFound();
});

it('o arquivo nao e acessivel por URL publica: disco privado fora da raiz publica e do projeto sincronizado', function () {
    $ator = S::atendente();
    $os = S::criar(F::LOJA_A, [], null, $ator);
    $anexo = I::enviar($ator, $os, I::jpeg());

    C::como($ator);
    foreach (['/'.$anexo->storage_key, '/storage/'.$anexo->storage_key, '/attachments/'.$anexo->storage_key] as $url) {
        // /storage/* cai na rota de serve do disco local do framework (403 sem assinatura); nenhuma devolve a foto.
        expect([403, 404])->toContain($this->get($url)->status());
    }
    expect(public_path($anexo->storage_key))->not->toBeFile()
        ->and(config('filesystems.disks.attachments.visibility'))->toBe('private')
        ->and(config('filesystems.links'))->not->toHaveKey(public_path('attachments'));
});

it('configuracao do disco: a raiz padrao fica fora de public e o disco nao e o publico', function () {
    $config = require base_path('config/filesystems.php');
    $raiz = (string) $config['disks']['attachments']['root'];

    expect(str_starts_with(str_replace('\\', '/', $raiz), str_replace('\\', '/', public_path())))->toBeFalse()
        ->and($config['disks']['attachments']['visibility'])->toBe('private')
        ->and($config['disks']['attachments']['throw'])->toBeTrue()
        ->and(str_contains((string) file_get_contents(base_path('compose.yaml')), 'ATTACHMENTS_PATH: /var/lib/tecnocel/attachments'))->toBeTrue();
});

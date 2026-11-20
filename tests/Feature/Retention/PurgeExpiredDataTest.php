<?php

use App\Domain\Identity\Models\User;
use App\Domain\Retention\Actions\PurgeExpiredData;
use App\Domain\Retention\PhotoRetention;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\ServiceOrders\Models\ServiceOrderAttachment;
use App\Domain\Warranty\WarrantyTermCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Support\AuthFixture as A;
use Tests\Support\FinanceFixture as M;
use Tests\Support\ImageFixture as I;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\TransitionFixture as X;
use Tests\Support\WarrantyFixture as W;
use Tests\Support\WebhookFixture as WH;

// D-46: eliminacao automatica pela politica da D-44. O banco de teste guarda linhas de outras execucoes e todos usam a
// mesma loja: cada teste passa um "agora" logo depois do prazo do que ele mesmo criou e confere so as proprias linhas.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

/** @return array{0: ServiceOrder, 1: ServiceOrderAttachment, 2: User} */
function osEntregueComFoto(int $loja = F::LOJA_A): array
{
    $admin = X::admin($loja);
    $os = M::entregue($admin, $loja);
    $foto = I::enviar($admin, $os, I::jpeg(40, 20));

    return [$os, $foto, $admin];
}

function prazoDaFoto(ServiceOrder $os): ?CarbonImmutable
{
    return F::em($os->store_id, fn () => PhotoRetention::keepUntil(ServiceOrder::query()->findOrFail($os->id)));
}

function fotoNoBanco(ServiceOrderAttachment $foto): object
{
    return F::em($foto->store_id, fn () => DB::table('service_order_attachments')->where('id', $foto->id)->first());
}

/** @return array{photos: int, files: int, messages: int} */
function purgar(int $loja, CarbonImmutable $agora, bool $simulacao = false): array
{
    return app(PurgeExpiredData::class)->handle($loja, $agora, $simulacao);
}

it('dentro do prazo nada muda; passado o prazo a foto e removida pelo sistema e o arquivo some do disco; repetir nao muda nada', function () {
    [$os, $foto] = osEntregueComFoto();
    $ate = prazoDaFoto($os);
    $entrega = CarbonImmutable::parse(X::recarregar($os)->delivered_at);
    expect($ate)->not->toBeNull()->and($ate->greaterThanOrEqualTo($entrega->addDays(120)))->toBeTrue();
    expect(Storage::disk('attachments')->exists($foto->storage_key))->toBeTrue();

    purgar(F::LOJA_A, $ate->subMinute());
    expect(fotoNoBanco($foto)->deleted_at)->toBeNull();

    $c = purgar(F::LOJA_A, $ate->addMinute(), simulacao: true);
    expect($c['photos'])->toBeGreaterThanOrEqual(1)->and(fotoNoBanco($foto)->deleted_at)->toBeNull();   // simulacao nao apaga

    purgar(F::LOJA_A, $ate->addMinute());
    $linha = fotoNoBanco($foto);
    expect($linha->deleted_at)->not->toBeNull()->and($linha->deleted_by_user_id)->toBeNull()
        ->and($linha->deleted_reason)->toBe('retencao_automatica')->and($linha->file_purged_at)->not->toBeNull()
        ->and(Storage::disk('attachments')->exists($foto->storage_key))->toBeFalse();

    $antes = fotoNoBanco($foto);
    purgar(F::LOJA_A, $ate->addMinutes(2));
    expect(fotoNoBanco($foto))->toEqual($antes);
});

it('a garantia extra da loja estende o prazo das fotos: fim da garantia mais 30 dias', function () {
    [$os] = osEntregueComFoto();
    $termo = F::em(F::LOJA_A, fn () => WarrantyTermCalculator::for(ServiceOrder::query()->findOrFail($os->id)));
    $fimGarantia = $termo->contractualEndsOn ?? $termo->legalEndsOn;
    $entrega = CarbonImmutable::parse(X::recarregar($os)->delivered_at);

    $esperado = $fimGarantia->addDays(30)->greaterThan($entrega->addDays(120)) ? $fimGarantia->addDays(30) : $entrega->addDays(120);
    expect(prazoDaFoto($os)->equalTo($esperado))->toBeTrue();
});

it('retorno em garantia aberto segura as fotos da OS original', function () {
    [$os, $foto, $admin] = osEntregueComFoto();
    W::abrir($admin, $os);

    expect(prazoDaFoto($os))->toBeNull();
    purgar(F::LOJA_A, CarbonImmutable::now()->addYears(2));
    expect(fotoNoBanco($foto)->deleted_at)->toBeNull();
});

it('a outra loja nao e tocada', function () {
    [, $fotoB] = osEntregueComFoto(F::LOJA_B);

    purgar(F::LOJA_A, CarbonImmutable::now()->addYears(2));
    expect(fotoNoBanco($fotoB)->deleted_at)->toBeNull()->and(Storage::disk('attachments')->exists($fotoB->storage_key))->toBeTrue();
});

it('o banco so aceita remocao sem usuario com o motivo fixo da retencao', function () {
    [, $foto] = osEntregueComFoto();

    expect(fn () => F::em(F::LOJA_A, fn () => DB::table('service_order_attachments')->where('id', $foto->id)->update(['deleted_at' => now(), 'deleted_by_user_id' => null, 'deleted_reason' => 'outro motivo'])))
        ->toThrow(QueryException::class, 'service_order_attachments_deleted_check');
    expect(fn () => F::em(F::LOJA_A, fn () => DB::table('service_order_attachments')->where('id', $foto->id)->update(['file_purged_at' => now()])))
        ->toThrow(QueryException::class, 'service_order_attachments_purged_check');
});

it('mensagens: so as finais com mais de 90 dias perdem telefone e variaveis; a pendente fica', function () {
    $final = WH::mensagem(F::LOJA_A, status: 'delivered');
    $pendente = WH::mensagem(F::LOJA_A, status: 'pending');
    $agora = CarbonImmutable::now()->addDays(91);

    purgar(F::LOJA_A, $agora);
    $f = F::em(F::LOJA_A, fn () => DB::table('whatsapp_messages')->where('id', $final['id'])->first());
    $p = F::em(F::LOJA_A, fn () => DB::table('whatsapp_messages')->where('id', $pendente['id'])->first());
    expect($f->to_phone)->toBeNull()->and($f->redacted_at)->not->toBeNull()->and($f->payload_vars)->toBe('{}')->and($f->wamid)->toBe($final['wamid'])
        ->and($p->to_phone)->not->toBeNull()->and($p->redacted_at)->toBeNull();
    expect(fn () => F::em(F::LOJA_A, fn () => DB::table('whatsapp_messages')->where('id', $pendente['id'])->update(['to_phone' => null])))
        ->toThrow(QueryException::class, 'whatsapp_messages_redacted_check');
});

it('a execucao real grava um evento retention_purged so com as contagens', function () {
    [$os] = osEntregueComFoto();
    $ate = prazoDaFoto($os);

    $c = purgar(F::LOJA_A, $ate->addMinute());
    $evento = F::em(F::LOJA_A, fn () => DB::table('security_events')->where('type', 'retention_purged')->orderByDesc('id')->first());
    expect($c['photos'])->toBeGreaterThanOrEqual(1)->and($evento)->not->toBeNull()
        ->and(array_keys(json_decode($evento->context, true)))->toEqualCanonicalizing(['photos', 'files', 'messages']);
});

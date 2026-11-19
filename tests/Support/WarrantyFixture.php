<?php

namespace Tests\Support;

use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Enums\ServiceOrderTransition as T;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\Warranty\Actions\DecideWarrantyCoverage;
use App\Domain\Warranty\Actions\OpenWarrantyReturn;
use App\Domain\Warranty\Actions\StartCoveredWarrantyRepair;
use App\Domain\Warranty\Models\WarrantyClaim;

/** Apoio dos testes de retorno em garantia (lote 3.5): abrir, levar ao diagnostico, decidir e iniciar o conserto. */
final class WarrantyFixture
{
    public static function abrir(User $ator, ServiceOrder $original, ?int $item = null, string $constatado = '', ?string $chave = null): ServiceOrder
    {
        return RlsFixture::em($original->store_id, fn () => app(OpenWarrantyReturn::class)
            ->handle($ator, $original->id, 'Tela voltou a piscar', '', '', $item, $constatado, $chave ?? bin2hex(random_bytes(16))));
    }

    /** Retorno com tecnico atribuido e em diagnostico (pronto para a decisao). */
    public static function emDiagnostico(User $admin, ServiceOrder $original, User $tecnico): ServiceOrder
    {
        $retorno = self::abrir($admin, $original);
        ServiceOrderFixture::atribuir($retorno, $tecnico);

        return TransitionFixture::agir($admin, TransitionFixture::recarregar($retorno), T::StartDiagnosis);
    }

    public static function decidir(User $ator, ServiceOrder $retorno, string $cobertura, string $motivo = 'Defeito na mesma tela trocada no conserto'): WarrantyClaim
    {
        return RlsFixture::em($retorno->store_id, fn () => app(DecideWarrantyCoverage::class)->handle($ator, $retorno->id, $cobertura, $motivo));
    }

    public static function iniciarCoberto(User $ator, ServiceOrder $retorno): ServiceOrder
    {
        $versao = TransitionFixture::recarregar($retorno)->version;

        return RlsFixture::em($retorno->store_id, fn () => app(StartCoveredWarrantyRepair::class)->handle($ator, $retorno->id, $versao));
    }

    public static function reclamacao(ServiceOrder $retorno): WarrantyClaim
    {
        return RlsFixture::em($retorno->store_id, fn () => WarrantyClaim::query()->where('service_order_id', $retorno->id)->firstOrFail());
    }
}

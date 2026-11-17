<?php

namespace Tests\Support;

use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Actions\TransitionServiceOrder;
use App\Domain\ServiceOrders\Data\TransitionRequest;
use App\Domain\ServiceOrders\Enums\ServiceOrderTransition as T;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Support\Money\Money;
use Illuminate\Support\Facades\DB;

/** Apoio dos testes do motor de estados: usuarios por papel, OS com tecnico e atalhos para chegar a cada estado. */
final class TransitionFixture
{
    /** Caminhos validos a partir de "recebido" (com tecnico atribuido) ate cada estado. */
    public const CAMINHOS = [
        'em_diagnostico' => [T::StartDiagnosis],
        'aguardando_aprovacao' => [T::StartDiagnosis, T::SendQuote],
        'aguardando_peca' => [T::StartDiagnosis, T::SendQuote, T::ApproveAwaitingPart],
        'em_conserto' => [T::StartDiagnosis, T::SendQuote, T::ApprovePartAvailable],
        'pronto_consertado' => [T::StartDiagnosis, T::SendQuote, T::ApprovePartAvailable, T::CompleteService],
        'pronto_sem_conserto' => [T::StartDiagnosis, T::SendQuote, T::RefuseQuote],
        'entregue' => [T::StartDiagnosis, T::SendQuote, T::ApprovePartAvailable, T::CompleteService, T::RegisterDelivery],
    ];

    public static function admin(int $loja = RlsFixture::LOJA_A): User
    {
        return RoleFixture::usuario([Role::Administrator], $loja);
    }

    public static function tecnico(int $loja = RlsFixture::LOJA_A): User
    {
        return RoleFixture::usuario([Role::Technician], $loja, mfa: false);
    }

    /** OS recem-aberta, com o tecnico informado atribuido (ou nenhum). */
    public static function os(int $loja = RlsFixture::LOJA_A, ?User $tecnico = null): ServiceOrder
    {
        $os = ServiceOrderFixture::criar($loja);
        if ($tecnico !== null) {
            ServiceOrderFixture::atribuir($os, $tecnico);
        }

        return self::recarregar($os);
    }

    public static function recarregar(ServiceOrder $os): ServiceOrder
    {
        return RlsFixture::em($os->store_id, fn () => ServiceOrder::query()->findOrFail($os->id));
    }

    /** Executa a transicao como o ator, na loja dele, com a versao atual (ou a informada). */
    public static function agir(User $ator, ServiceOrder $os, T $acao, ?string $motivo = null, ?string $chave = null, ?int $versao = null, ?string $retirou = null, ?Money $valor = null): ServiceOrder
    {
        return RlsFixture::em($os->store_id, function () use ($ator, $os, $acao, $motivo, $chave, $versao, $retirou, $valor): ServiceOrder {
            $atual = ServiceOrder::query()->findOrFail($os->id);

            return app(TransitionServiceOrder::class)->handle($ator, $os->id, $acao, new TransitionRequest($versao ?? $atual->version, $motivo, $chave, $retirou, $valor));
        });
    }

    /** Leva a OS por um dos CAMINHOS como administrador (a entrega usa Fulano e valor 100,00 ou zero sem conserto). */
    public static function levar(ServiceOrder $os, string $destino, ?User $admin = null): ServiceOrder
    {
        $admin ??= self::admin($os->store_id);
        foreach (self::CAMINHOS[$destino] as $acao) {
            $valor = $acao === T::RegisterDelivery ? Money::ofCents(10000) : null;
            $os = self::agir($admin, $os, $acao, retirou: $acao === T::RegisterDelivery ? 'Fulano de Tal' : null, valor: $valor);
        }

        return $os;
    }

    /** @return list<object> eventos da OS em ordem */
    public static function eventos(ServiceOrder $os): array
    {
        return RlsFixture::em($os->store_id, fn () => DB::table('service_order_events')->where('service_order_id', $os->id)->orderBy('id')->get()->all());
    }
}

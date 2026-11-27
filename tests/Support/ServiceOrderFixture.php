<?php

namespace Tests\Support;

use App\Domain\Customers\Models\Customer;
use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Actions\OpenServiceOrder;
use App\Domain\ServiceOrders\Data\IntakeData;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Ordens de servico sinteticas por loja, criadas pela Action real (protocolo e RLS incluidos). */
final class ServiceOrderFixture
{
    public const IMEI_VALIDO = '490154203237518';

    public static function atendente(int $loja = RlsFixture::LOJA_A): User
    {
        return RoleFixture::usuario([Role::Attendant], $loja, mfa: false);
    }

    /** @param  array<string, string>  $o */
    public static function dados(array $o = []): IntakeData
    {
        return IntakeData::make(
            $o['brand'] ?? 'Samsung',
            $o['model'] ?? 'Galaxy A15',
            $o['imei'] ?? '',
            $o['color'] ?? '',
            $o['physical'] ?? '',
            $o['accessories'] ?? '',
            $o['lock'] ?? 'not_informed',
            $o['defect'] ?? 'Nao liga',
            $o['date'] ?? '',
            $o['type'] ?? 'phone',
            $o['storage'] ?? '',
        );
    }

    /** @param  array<string, string>  $o */
    public static function criar(int $loja = RlsFixture::LOJA_A, array $o = [], ?Customer $cliente = null, ?User $ator = null): ServiceOrder
    {
        $ator ??= self::atendente($loja);
        $cliente ??= CustomerFixture::criar($loja);

        return RlsFixture::em($loja, fn () => app(OpenServiceOrder::class)->handle($ator, $cliente->id, self::dados($o), bin2hex(random_bytes(16))));
    }

    /** Atribui um tecnico direto no banco (a atribuicao pela tela chega no lote 2.4). */
    public static function atribuir(ServiceOrder $os, User $tecnico): void
    {
        RlsFixture::em($os->store_id, fn () => DB::table('service_orders')->where('id', $os->id)->update(['assigned_technician_id' => $tecnico->id]));
    }

    /**
     * Linha crua para inserir direto no banco (testes de constraint e RLS).
     *
     * @param  array<string, mixed>  $o
     * @return array<string, mixed>
     */
    public static function linha(int $loja, int $clienteId, int $usuarioId, array $o = []): array
    {
        return array_merge([
            'store_id' => $loja,
            'public_id' => (string) Str::uuid(),
            'number' => random_int(100000000, 900000000),
            'creation_key' => bin2hex(random_bytes(16)),
            'customer_id' => $clienteId,
            'device_brand' => 'Marca',
            'device_model' => 'Modelo',
            'reported_defect' => 'Nao liga',
            'received_by_user_id' => $usuarioId,
        ], $o);
    }
}

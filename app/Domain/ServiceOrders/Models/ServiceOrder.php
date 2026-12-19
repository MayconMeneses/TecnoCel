<?php

namespace App\Domain\ServiceOrders\Models;

use App\Domain\Customers\Models\Customer;
use App\Domain\Devices\Enums\DeviceType;
use App\Domain\Identity\Models\User;
use App\Domain\ServiceOrders\Enums\LockAccessStatus;
use App\Domain\ServiceOrders\Enums\ServiceOrderOutcome;
use App\Domain\ServiceOrders\Enums\ServiceOrderStatus;
use App\Domain\SupportMode\SupportMasking;
use App\Support\Tenancy\BelongsToStore;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Ordem de servico (secao 11): uma por aparelho. Escopo global + RLS; sem mass assignment. O status so muda pelo
 * motor de transicoes do lote 2.2. Nao existe atributo de senha ou padrao do aparelho (D-06).
 *
 * @property int $id
 * @property int $store_id
 * @property string $public_id
 * @property int $number
 * @property int $number_year
 * @property string $creation_key
 * @property int $customer_id
 * @property ?DeviceType $device_type
 * @property ?string $device_storage
 * @property string $device_brand
 * @property string $device_model
 * @property ?string $device_imei
 * @property ?string $device_color
 * @property ?string $physical_condition
 * @property ?string $accessories
 * @property LockAccessStatus $lock_access_status
 * @property string $reported_defect
 * @property ServiceOrderStatus $status
 * @property ?ServiceOrderOutcome $outcome
 * @property string $kind
 * @property ?int $origin_service_order_id
 * @property int $version
 * @property ?int $assigned_technician_id
 * @property ?string $diagnosis
 * @property ?string $planned_service
 * @property int $received_by_user_id
 * @property Carbon $received_at
 * @property ?Carbon $expected_at
 * @property ?Carbon $completed_at
 * @property ?Carbon $made_available_at
 * @property ?Carbon $delivered_at
 * @property ?string $delivered_to_name
 * @property ?int $delivered_by_user_id
 * @property ?string $charged_base_amount
 * @property Carbon $created_at
 */
final class ServiceOrder extends Model
{
    use BelongsToStore;

    protected $table = 'service_orders';

    protected $guarded = ['*'];

    protected $dateFormat = 'Y-m-d H:i:sP';

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return [
            'status' => ServiceOrderStatus::class,
            'outcome' => ServiceOrderOutcome::class,
            'version' => 'integer',
            'number' => 'integer',
            'number_year' => 'integer',
            'lock_access_status' => LockAccessStatus::class,
            'device_type' => DeviceType::class,
            'received_at' => 'datetime',
            'expected_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    /** URLs usam o identificador publico (uuid), nao o sequencial. */
    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<User, $this> */
    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by_user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function deliveredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delivered_by_user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_technician_id');
    }

    /** Protocolo exibido ao cliente e ao balcao (D-58): numero do ano na loja e o ano com dois digitos, ex.: 001/26. */
    public function protocol(): string
    {
        return self::formatProtocol($this->number, $this->number_year);
    }

    public static function formatProtocol(int $numero, int $ano): string
    {
        return str_pad((string) $numero, 3, '0', STR_PAD_LEFT).'/'.str_pad((string) ($ano % 100), 2, '0', STR_PAD_LEFT);
    }

    /** @return Attribute<?string, never> quem retirou, mascarado para o suporte sem "Dados dos clientes" (D-82) */
    protected function deliveredToName(): Attribute
    {
        return Attribute::get(fn (?string $v) => SupportMasking::name($v));
    }
}

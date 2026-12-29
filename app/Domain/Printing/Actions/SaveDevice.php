<?php

namespace App\Domain\Printing\Actions;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\Printing\Models\PrintDevice;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** Cadastra ou altera a impressora de cupom. */
final class SaveDevice
{
    public const LETRAS = ['plain' => 'Sem acentos (sempre funciona)', 'cp860' => 'Acentos, tabela 860', 'cp858' => 'Acentos, tabela 858'];

    public const LIGACOES = ['serial' => 'Bluetooth comum ou cabo USB', 'ble' => 'Bluetooth BLE'];

    public function handle(User $ator, ?string $publicId, string $nome, string $ligacao, string $letras, bool $qrProprio, bool $gaveta, bool $ordens = true, bool $vendas = true): PrintDevice
    {
        Gate::forUser($ator)->authorize(Permission::PrinterConfigure->value);
        if ($ator->isSupport()) {
            throw new AuthorizationException('O suporte não mexe na impressora da loja.');
        }
        $nome = trim($nome);
        $erros = array_filter([
            'name' => mb_strlen($nome) < 2 || mb_strlen($nome) > 60 ? 'Dê um nome à impressora (2 a 60 caracteres).' : null,
            'connection' => isset(self::LIGACOES[$ligacao]) ? null : 'Escolha a ligação.',
            'charset' => isset(self::LETRAS[$letras]) ? null : 'Escolha o tipo de letra.',
        ]);
        if ($erros !== []) {
            throw ValidationException::withMessages($erros);
        }
        try {
            return DB::transaction(function () use ($publicId, $nome, $ligacao, $letras, $qrProprio, $gaveta, $ordens, $vendas): PrintDevice {
                $d = $publicId === null ? new PrintDevice : PrintDevice::query()->where('public_id', $publicId)->whereNull('archived_at')->firstOrFail();
                $d->forceFill(['name' => $nome, 'connection' => $ligacao, 'charset' => $letras, 'native_qr' => $qrProprio, 'opens_drawer' => $gaveta, 'auto_orders' => $ordens, 'auto_sales' => $vendas])->save();

                return $d->refresh();
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['name' => 'Já existe uma impressora com esse nome.']);
        }
    }
}

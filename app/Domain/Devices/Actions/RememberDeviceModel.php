<?php

namespace App\Domain\Devices\Actions;

use App\Domain\Devices\Catalog\DeviceCatalog;
use App\Domain\Devices\Enums\DeviceType;
use App\Domain\Devices\Models\DeviceModel;
use App\Support\Tenancy\CurrentStore;

/**
 * Guarda no catalogo da loja (D-61) o modelo ou a capacidade que ainda nao estava nele, para aparecer na proxima venda,
 * entrada no estoque ou OS. Roda dentro da transacao da Action que grava o aparelho, com a permissao dela; nao tem
 * tela propria. Dois cadastros ao mesmo tempo do mesmo modelo: o banco guarda um (indice unico) e o outro e ignorado.
 */
final class RememberDeviceModel
{
    private const MAX_STORAGES = 20;

    public function __construct(private readonly CurrentStore $loja) {}

    public function handle(DeviceType $tipo, string $marca, string $modelo, ?string $capacidade): void
    {
        $catalogo = new DeviceCatalog;
        if ($catalogo->knows($tipo, $marca, $modelo, $capacidade)) {
            return;
        }
        $existente = DeviceModel::query()->where('type', $tipo->value)->get()
            ->first(fn (DeviceModel $m): bool => DeviceCatalog::chave($m->brand) === DeviceCatalog::chave($marca) && DeviceCatalog::chave($m->model) === DeviceCatalog::chave($modelo));
        if ($existente !== null) {
            $chaves = array_map(DeviceCatalog::chave(...), $existente->storages);
            if ($capacidade !== null && ! in_array(DeviceCatalog::chave($capacidade), $chaves, true) && count($chaves) < self::MAX_STORAGES) {
                $existente->forceFill(['storages' => [...$existente->storages, $capacidade]])->save();
            }

            return;
        }
        // Modelo da lista pronta com capacidade nova: a linha da loja usa a grafia da lista e guarda so a capacidade a mais.
        $marcaDaLista = $this->nomeEm($catalogo->brands($tipo), $marca) ?? $marca;
        $modeloDaLista = $this->nomeEm($catalogo->models($tipo, $marcaDaLista), $modelo) ?? $modelo;
        DeviceModel::query()->insertOrIgnore([
            'store_id' => $this->loja->require(),
            'type' => $tipo->value,
            'brand' => $marcaDaLista,
            'model' => $modeloDaLista,
            'storages' => json_encode($capacidade === null ? [] : [$capacidade], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
        ]);
    }

    /** @param  list<string>  $nomes */
    private function nomeEm(array $nomes, string $procurado): ?string
    {
        foreach ($nomes as $nome) {
            if (DeviceCatalog::chave($nome) === DeviceCatalog::chave($procurado)) {
                return $nome;
            }
        }

        return null;
    }
}

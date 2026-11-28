<?php

use App\Domain\Devices\Catalog\BuiltInCatalog;
use App\Domain\Devices\Catalog\DeviceCatalog;
use App\Domain\Devices\Enums\DeviceType;
use App\Domain\Devices\Models\DeviceModel;
use App\Domain\Finance\Actions\RecordStoreSale;
use App\Domain\Finance\Models\StoreSale;
use App\Domain\Identity\Models\User;
use App\Domain\Stock\Actions\CreateStockItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\ServiceOrderFixture as S;
use Tests\Support\StockFixture as K;
use Tests\Support\TransitionFixture as X;

// D-61: lista pronta de marcas, modelos e capacidades, mais o que cada loja acrescenta (so a propria loja ve).
// A escolha so sugere: venda, estoque e OS gravam o texto; modelo ou capacidade nova fica guardada para a proxima vez.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
});

/** Venda avulsa de aparelho com tipo, marca, modelo e armazenamento informados. */
function vendaDoTipo(User $ator, string $tipo, string $marca, string $modelo, string $capacidade = '', string $imei = ''): void
{
    F::em($ator->store_id, fn () => app(RecordStoreSale::class)->handle($ator, 'device', '', '1', '300,00', '', 'pix',
        ['type' => $tipo, 'brand' => $marca, 'model' => $modelo, 'condition' => 'new', 'imei' => $imei, 'storage' => $capacidade]));
}

it('a lista pronta traz marcas, modelos e as capacidades de cada modelo, em ordem de tamanho', function () {
    $cat = F::em(F::LOJA_A, fn () => new DeviceCatalog);

    expect(F::em(F::LOJA_A, fn () => $cat->brands(DeviceType::Phone)))->toContain('Samsung', 'Apple', 'Motorola', 'Xiaomi', 'Realme')
        ->and(F::em(F::LOJA_A, fn () => $cat->models(DeviceType::Phone, ' samsung ')))->toContain('Galaxy A15', 'Galaxy S25 Ultra')
        ->and(F::em(F::LOJA_A, fn () => $cat->storages(DeviceType::Phone, 'Apple', 'iphone 17 pro max')))->toBe(['256 GB', '512 GB', '1 TB', '2 TB'])
        ->and(F::em(F::LOJA_A, fn () => $cat->brands(DeviceType::Audio)))->toContain('JBL', 'Apple')
        ->and(BuiltInCatalog::storageLabel(64))->toBe('64 GB')->and(BuiltInCatalog::storageLabel(2048))->toBe('2 TB');
});

it('a pesquisa acha por pedacos de marca e modelo, sem diferenca de maiusculas e acentos, so do tipo escolhido', function () {
    $achar = fn (DeviceType $t, string $q): array => F::em(F::LOJA_A, fn () => array_map(fn (array $r): string => $r['brand'].' '.$r['model'], (new DeviceCatalog)->search($t, $q, 50)));

    expect($achar(DeviceType::Phone, 'a15 SAM'))->toContain('Samsung Galaxy A15', 'Samsung Galaxy A15 5G')
        ->and($achar(DeviceType::Phone, 'iphone se (3'))->toBe(['Apple iPhone SE (3ª geração)'])
        ->and($achar(DeviceType::Phone, 'ipad'))->toBe([])
        ->and($achar(DeviceType::Tablet, 'ipad air'))->toContain('Apple iPad Air (M2)')
        ->and($achar(DeviceType::Phone, '   '))->toBe([]);
});

it('pesquisa com erro de digitacao sugere a forma da lista, so quando ela acha modelos', function () {
    $sugestao = fn (DeviceType $t, string $texto): ?string => F::em(F::LOJA_A, fn () => (new DeviceCatalog)->suggest($t, $texto));

    expect($sugestao(DeviceType::Phone, 'motorla g54'))->toBe('Motorola G54')
        ->and($sugestao(DeviceType::Phone, 'Xiomi'))->toBe('Xiaomi')
        ->and($sugestao(DeviceType::Phone, 'galaxy a15'))->toBeNull()      // ja acha: sem sugestao
        ->and($sugestao(DeviceType::Phone, 'galaxy a99'))->toBeNull()      // "a99" curto nao vira outro modelo
        ->and($sugestao(DeviceType::Phone, 'qwerty uiop'))->toBeNull()
        ->and($sugestao(DeviceType::Watch, 'samsumg'))->toBe('Samsung');
});

it('modelo novo vendido fica no catalogo da loja; a outra loja nao ve (escopo e RLS)', function () {
    $admin = X::admin();
    $marca = 'Marca'.bin2hex(random_bytes(3));
    vendaDoTipo($admin, 'phone', $marca, 'Modelo X1', '64 GB');

    $cat = fn (int $loja): array => F::em($loja, fn () => (new DeviceCatalog)->models(DeviceType::Phone, $marca));
    expect($cat(F::LOJA_A))->toBe(['Modelo X1'])
        ->and(F::em(F::LOJA_A, fn () => (new DeviceCatalog)->storages(DeviceType::Phone, strtolower($marca), 'modelo x1')))->toBe(['64 GB'])
        ->and($cat(F::LOJA_B))->toBe([])
        ->and(F::em(F::LOJA_B, fn () => DB::table('device_models')->where('brand', $marca)->count()))->toBe(0);
});

it('capacidade nova de um modelo da lista pronta entra na lista dele, sem repetir as que ja existem', function () {
    $admin = X::admin(F::LOJA_B);
    // Capacidade sorteada (entre 65 e 999 GB): o teste nao depende do que rodadas anteriores guardaram na loja B.
    $nova = random_int(65, 999).' GB';
    $antes = F::em(F::LOJA_B, fn () => (new DeviceCatalog)->storages(DeviceType::Phone, 'Motorola', 'Moto E13'));
    vendaDoTipo($admin, 'phone', 'motorola', 'moto e13', $nova);
    vendaDoTipo($admin, 'phone', 'Motorola', 'Moto E13', strtolower($nova));
    vendaDoTipo($admin, 'phone', 'Motorola', 'Moto E13', '64 GB');

    $depois = F::em(F::LOJA_B, fn () => (new DeviceCatalog)->storages(DeviceType::Phone, 'Motorola', 'Moto E13'));
    $linha = F::em(F::LOJA_B, fn () => DeviceModel::query()->where('type', 'phone')->get()->first(fn (DeviceModel $m): bool => $m->model === 'Moto E13'));

    expect($antes)->toContain('64 GB')->not->toContain($nova)
        ->and($depois)->toHaveCount(count($antes) + 1)->toContain($nova)
        ->and(array_search($nova, $depois, true))->toBeGreaterThan(array_search('64 GB', $depois, true))
        ->and($linha?->brand)->toBe('Motorola')->and(array_count_values($linha === null ? [] : $linha->storages)[$nova] ?? 0)->toBe(1);
});

it('relogio e fone nao aceitam IMEI e vendem sem termo de garantia; tablet tem termo', function () {
    $admin = X::admin();

    expect(fn () => vendaDoTipo($admin, 'watch', 'Apple', 'Apple Watch Series 10', '', K::imei()))->toThrow(ValidationException::class)
        ->and(fn () => vendaDoTipo($admin, 'relogio', 'Apple', 'Apple Watch Series 10'))->toThrow(ValidationException::class);

    vendaDoTipo($admin, 'audio', 'JBL', 'Tune 520BT');
    vendaDoTipo($admin, 'tablet', 'Samsung', 'Galaxy Tab A9', '64 GB', K::imei());
    $vendas = F::em(F::LOJA_A, fn () => StoreSale::query()->orderByDesc('id')->limit(2)->get());

    expect($vendas[0]->device_type)->toBe(DeviceType::Tablet)->and($vendas[0]->hasWarrantyTerm())->toBeTrue()
        ->and($vendas[1]->device_type)->toBe(DeviceType::Audio)->and($vendas[1]->hasWarrantyTerm())->toBeFalse();
    C::como($admin);
    $this->get(route('vendas.termo', ['sale' => $vendas[1]->public_id]))->assertNotFound();
    $this->get(route('vendas.termo', ['sale' => $vendas[0]->public_id]))->assertOk();
});

it('o estoque guarda o tipo e a venda do item copia o tipo; a OS guarda tipo e armazenamento', function () {
    $admin = X::admin();
    $item = F::em(F::LOJA_A, fn () => app(CreateStockItem::class)->handle($admin, ['kind' => 'device', 'unitCost' => '900,00', 'salePrice' => '1.500,00'], [
        'type' => 'tablet', 'brand' => 'Apple', 'model' => 'iPad (A16)', 'condition' => 'new', 'imei' => K::imei(), 'storage' => '128 GB',
    ]));
    $venda = F::em(F::LOJA_A, fn () => app(RecordStoreSale::class)->handle($admin, '', '', '1', '1.500,00', '', 'pix', [], $item->public_id));
    $os = S::criar(F::LOJA_A, ['type' => 'tablet', 'brand' => 'Samsung', 'model' => 'Galaxy Tab S9 FE', 'storage' => '256 GB']);

    expect($item->device_type)->toBe(DeviceType::Tablet)->and($venda->device_type)->toBe(DeviceType::Tablet)
        ->and($os->device_type)->toBe(DeviceType::Tablet)->and($os->device_storage)->toBe('256 GB')
        ->and(S::criar()->device_type)->toBe(DeviceType::Phone);
});

it('marca e modelo novos entram sozinhos na lista ao salvar pela venda, pelo estoque e pela OS, cada um uma vez', function () {
    $admin = X::admin();
    $fim = substr((string) hrtime(true), -6);
    $na = fn (string $marca): array => F::em(F::LOJA_A, fn () => (new DeviceCatalog)->models(DeviceType::Phone, $marca));

    vendaDoTipo($admin, 'phone', "Venda{$fim}", 'Modelo V1');
    F::em(F::LOJA_A, fn () => app(CreateStockItem::class)->handle($admin, ['kind' => 'device'], [
        'type' => 'phone', 'brand' => "Estoque{$fim}", 'model' => 'Modelo E1', 'condition' => 'new',
    ]));
    S::criar(F::LOJA_A, ['type' => 'phone', 'brand' => "Ordem{$fim}", 'model' => 'Modelo O1']);
    S::criar(F::LOJA_A, ['type' => 'phone', 'brand' => "ordem{$fim}", 'model' => ' modelo  o1 ']);   // mesmo, outra grafia

    expect($na("Venda{$fim}"))->toBe(['Modelo V1'])->and($na("Estoque{$fim}"))->toBe(['Modelo E1'])->and($na("Ordem{$fim}"))->toBe(['Modelo O1'])
        ->and(F::em(F::LOJA_A, fn () => (new DeviceCatalog)->brands(DeviceType::Phone)))->toContain("Venda{$fim}", "Estoque{$fim}", "Ordem{$fim}")
        ->and(F::em(F::LOJA_B, fn () => (new DeviceCatalog)->brands(DeviceType::Phone)))->not->toContain("Venda{$fim}");
});

it('atualizacao de 2026-11-28: iPhone 18 e Galaxy A10 com as versoes, e a lista sem nome repetido nem capacidade fora de ordem', function () {
    $achar = fn (string $texto): array => F::em(F::LOJA_A, fn () => array_map(fn (array $r): string => $r['brand'].' '.$r['model'], (new DeviceCatalog)->search(DeviceType::Phone, $texto, 20)));

    expect($achar('iphone 18'))->toBe(['Apple iPhone 18 Pro', 'Apple iPhone 18 Pro Max'])
        ->and($achar('galaxy a10'))->toBe(['Samsung Galaxy A10', 'Samsung Galaxy A10s'])
        ->and($achar('iphone duo'))->toBe(['Apple iPhone Duo'])
        ->and($achar('moto g77'))->toBe(['Motorola Moto G77'])
        ->and($achar('note 17 pro'))->toBe(['Xiaomi Redmi Note 17 Pro', 'Xiaomi Redmi Note 17 Pro Max 5G'])
        ->and(F::em(F::LOJA_A, fn () => (new DeviceCatalog)->storages(DeviceType::Phone, 'Apple', 'iPhone 18 Pro Max')))->toBe(['256 GB', '512 GB', '1 TB', '2 TB'])
        ->and(F::em(F::LOJA_A, fn () => (new DeviceCatalog)->storages(DeviceType::Phone, 'Samsung', 'Galaxy A10')))->toBe(['32 GB']);

    $gb = fn (string $c): int => (int) $c * (str_ends_with($c, 'TB') ? 1024 : 1);
    foreach (DeviceType::cases() as $tipo) {
        foreach (BuiltInCatalog::of($tipo) as $marca => $modelos) {
            $chaves = array_map(fn (string $m): string => DeviceCatalog::chave($m), array_keys($modelos));
            expect(count($chaves))->toBe(count(array_unique($chaves)), "{$marca}: modelo repetido");
            foreach ($modelos as $modelo => $capacidades) {
                $ordenadas = $capacidades;
                usort($ordenadas, fn (string $a, string $b): int => $gb($a) <=> $gb($b));
                expect($capacidades)->toBe(array_values(array_unique($ordenadas)), "{$marca} {$modelo}");
            }
        }
    }
    expect(count(BuiltInCatalog::of(DeviceType::Phone)['Samsung']))->toBeGreaterThan(100)
        ->and(count(BuiltInCatalog::of(DeviceType::Phone)['Apple']))->toBeGreaterThanOrEqual(45);
});

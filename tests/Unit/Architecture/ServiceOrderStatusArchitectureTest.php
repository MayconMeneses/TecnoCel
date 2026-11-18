<?php

use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\ServiceOrders\Models\ServiceOrderEvent;
use Illuminate\Database\Eloquent\MassAssignmentException;

// PERMISSIONS_MATRIX secao 6 / DATABASE 03: status nunca e atribuivel em massa e so o motor TransitionServiceOrder o escreve.

/** Arquivos que podem gravar status: o motor (transicoes) e a abertura (status inicial "recebido"). */
const ESCRITORES_DE_STATUS = [
    'app/Domain/ServiceOrders/Actions/TransitionServiceOrder.php',
    'app/Domain/ServiceOrders/Actions/OpenServiceOrder.php',
];

/** Padroes que gravam status ou escrevem em service_orders sem passar pelo motor. */
const PADROES_ESCRITA_DE_STATUS = [
    '~[\'"]status[\'"]\s*=>(?!\s*(ServiceOrderStatus::class|QuoteStatus::))~',
    '~->status\s*=[^=>]~',
    '~service_orders[\'"]\)[^;]*->(update|insert|upsert)\(~',
    '~ServiceOrder::[^;]*->(update|insert|upsert|create|forceCreate)\(~',
    '~\$(os|order|ordem|serviceOrder)->(save|update|delete)\(~',
];

/** @return array<string, string> */
function fontesDeAppParaStatus(): array
{
    $raiz = dirname(__DIR__, 3);
    $fontes = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($raiz.'/app', FilesystemIterator::SKIP_DOTS)) as $arquivo) {
        if ($arquivo->getExtension() === 'php') {
            $fontes[str_replace('\\', '/', substr($arquivo->getPathname(), strlen($raiz) + 1))] = (string) file_get_contents($arquivo->getPathname());
        }
    }

    return $fontes;
}

function escreveStatusDaOs(string $conteudo): bool
{
    if (! str_contains($conteudo, 'ServiceOrder') && ! str_contains($conteudo, 'service_orders')) {
        return false;
    }
    foreach (PADROES_ESCRITA_DE_STATUS as $padrao) {
        if (preg_match($padrao, $conteudo) === 1) {
            return true;
        }
    }

    return false;
}

it('status e outcome nao sao atribuiveis em massa (fill recusa)', function () {
    expect(fn () => (new ServiceOrder)->fill(['status' => 'entregue']))->toThrow(MassAssignmentException::class)
        ->and(fn () => (new ServiceOrder)->fill(['outcome' => 'repaired', 'version' => 99]))->toThrow(MassAssignmentException::class)
        ->and(fn () => (new ServiceOrderEvent)->fill(['type' => 'delivered', 'to_status' => 'entregue']))->toThrow(MassAssignmentException::class);
});

it('so o motor (e a abertura, com o status inicial) escreve em service_orders fora do que a Action de cada lote liga a ele', function () {
    $achados = [];
    foreach (fontesDeAppParaStatus() as $caminho => $conteudo) {
        if (! in_array($caminho, ESCRITORES_DE_STATUS, true) && escreveStatusDaOs($conteudo)) {
            $achados[] = $caminho;
        }
    }

    expect($achados)->toBe([]);
    foreach (ESCRITORES_DE_STATUS as $arquivo) {
        expect(file_exists(dirname(__DIR__, 3).'/'.$arquivo))->toBeTrue();
    }
});

it('o detector acusa escritor de status fora do motor (prova de que o teste enxerga o problema)', function () {
    expect(escreveStatusDaOs("<?php \$os = new ServiceOrder; \$os->forceFill(['status' => X::Y])->save();"))->toBeTrue()
        ->and(escreveStatusDaOs("<?php DB::table('service_orders')->where('id', 1)->update(['x' => 1]);"))->toBeTrue()
        ->and(escreveStatusDaOs('<?php $os = ServiceOrder::query()->find(1); return $os->status;'))->toBeFalse();
});

it('ninguem apaga OS nem evento pelo codigo da aplicacao', function () {
    $achados = [];
    foreach (fontesDeAppParaStatus() as $caminho => $conteudo) {
        if (preg_match('~table\([\'"](service_orders|service_order_events)[\'"]\)[^;]*->(delete|truncate)\(|ServiceOrder(Event)?::[^;]*->(delete|forceDelete|truncate)\(|DELETE\s+FROM\s+service_order~i', $conteudo) === 1) {
            $achados[] = $caminho;
        }
    }

    expect($achados)->toBe([]);
});

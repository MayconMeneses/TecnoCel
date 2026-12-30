<?php

use App\Domain\Identity\Enums\Permission;
use App\Domain\SupportMode\SupportPermissions;
use App\Domain\SupportMode\SupportWrites;
use Livewire\Component;

// Fase 4 (T-21): toda acao publica de todo componente Livewire esta classificada para o suporte: escrita da lista
// (com logWrite), sem escrita, ou recusada. Acao nova sem classificacao reprova aqui e obriga a revisao.

/** Recusadas ao suporte (revisado em 2026-12-19): gravam, ou mostram o que o suporte nao ve (senha do aparelho). */
const SUPORTE_RECUSADAS = [
    'credit' => ['receive', 'writeOff', 'reverse'],
    'customers.consents' => ['record'], 'customers.delete' => ['delete'], 'customers.form' => ['save'],
    'finance.adjustments' => ['save'], 'finance.cart' => ['remove', 'abandon', 'checkout', 'addItem', 'putOne', 'takeOne', 'openDiscount', 'clearDiscount'],
    'finance.costs' => ['record', 'void'], 'finance.expenses' => ['record', 'void'], 'finance.payments' => ['record', 'startRefund', 'refund'],
    'finance.recurring-expenses' => ['create', 'adjust', 'end'], 'finance.sales' => ['vendaDoCarrinho', 'void'],
    'identity.users.form' => ['save', 'resetPassword', 'resetMfa'], 'identity.users' => ['deactivate', 'delete'],
    'quotes.decision' => ['approve', 'refuse'], 'quotes.editor' => ['addItem', 'removeItem', 'save', 'send', 'revise'],
    'service-orders.attachments' => ['save', 'remove', '_startUpload', '_finishUpload', '_uploadErrored', '_removeUpload'],
    'service-orders.delivery' => ['deliver', 'refreshAmount'], 'service-orders.execution' => ['run', 'choose'], 'service-orders.choose-customer' => ['startCustomer', 'createCustomer'],
    'service-orders.form' => ['save', 'typeDevice', 'removePhoto', '_startUpload', '_finishUpload', '_uploadErrored', '_removeUpload'],
    'service-orders.schedule' => ['save'], 'service-orders.show' => ['assign', 'startDiagnosis', 'saveDiagnosis'],
    'service-orders.intake-receipt' => ['sign', 'printTicket'], 'printing.printers' => ['edit', 'save', 'test'], // D-101 e D-114
    'service-orders.tracking-link' => ['createLink', 'revokeLink'], // D-99
    'service-orders.unlock-secret-panel' => ['reveal'], 'settings.after-sales-toggle' => ['toggle'], 'settings.order-label-form' => ['save'], 'settings.card-machines' => ['save'],
    'settings.pix-form' => ['save', 'saveImage', 'removeImage', '_startUpload', '_finishUpload', '_uploadErrored', '_removeUpload'],
    'settings.store-logo-form' => ['save', 'remove', '_startUpload', '_finishUpload', '_uploadErrored', '_removeUpload'],
    // D-87: a tela da primeira logo grava "ja viu" no proprio usuario; o suporte nunca e levado a ela.
    'settings.logo-onboarding' => ['logoAlterado', 'continuar'],
    // D-89: a foto do item fica fora da lista de escrita do suporte (D-85: so cadastro e ajuste).
    'stock.create' => ['_startUpload', '_finishUpload', '_uploadErrored', '_removeUpload'],
    'stock.photo-form' => ['save', 'remove', '_startUpload', '_finishUpload', '_uploadErrored', '_removeUpload'],
    'settings.store-settings-form' => ['save'], 'settings.warranty-terms-form' => ['save'],
    'stock.show' => ['remove', 'entry', 'archive'], 'support-mode.release' => ['release', 'revoke'], 'warranty.claim-panel' => ['decide', 'startRepair'], 'warranty.open-return' => ['open'],
];

/** @return array<string, list<string>> nome do componente => acoes publicas */
function acoesPublicasLivewire(): array
{
    $base = app_path('Livewire');
    $ignorar = ['mount', 'render', 'boot', 'booted', 'hydrate', 'dehydrate', 'rendering', 'rendered', '__construct'];
    $mapa = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS)) as $arq) {
        $classe = 'App\\Livewire\\'.str_replace(['/', '.php'], ['\\', ''], substr($arq->getPathname(), strlen($base) + 1));
        if (! class_exists($classe) || ! is_subclass_of($classe, Component::class) || (new ReflectionClass($classe))->isAbstract()) {
            continue;
        }
        $acoes = [];
        foreach ((new ReflectionClass($classe))->getMethods(ReflectionMethod::IS_PUBLIC) as $m) {
            $n = $m->getName();
            if ($m->isStatic() || str_starts_with($m->getDeclaringClass()->getName(), 'Livewire\\') || in_array($n, $ignorar, true)
                || str_starts_with($n, 'updated') || str_starts_with($n, 'updating')) {
                continue;
            }
            $acoes[] = $n;
        }
        $mapa[app('livewire')->new($classe)->getName()] = $acoes;
    }

    return $mapa;
}

it('toda acao publica de todo componente esta classificada para o suporte', function () {
    $sem = [];
    foreach (acoesPublicasLivewire() as $nome => $acoes) {
        foreach ($acoes as $acao) {
            $ok = isset(SupportWrites::WRITES[$nome.'::'.$acao]) || in_array($acao, SupportWrites::READS_ANY, true)
                || in_array($acao, SupportWrites::READS[$nome] ?? [], true) || in_array($acao, SUPORTE_RECUSADAS[$nome] ?? [], true);
            if (! $ok) {
                $sem[] = $nome.'::'.$acao;
            }
        }
    }
    expect($sem)->toBe([]);
});

it('a lista de escrita do suporte so tem o cadastro e o ajuste do estoque (D-85), e nada recusado aparece como leitura', function () {
    expect(array_keys(SupportWrites::WRITES))->toBe(['stock.create::save', 'stock.show::update', 'stock.show::adjust']);
    foreach (SUPORTE_RECUSADAS as $nome => $acoes) {
        expect(array_intersect($acoes, SupportWrites::READS[$nome] ?? []))->toBe([])->and(array_intersect($acoes, SupportWrites::READS_ANY))->toBe([]);
    }
});

it('em nenhuma combinacao o suporte recebe usuarios, estorno, apagar ou exportar, cobranca, WhatsApp ou mexer em OS', function () {
    $valores = fn (array $lista): array => array_map(fn (Permission $p) => $p->value, $lista);
    $todas = $valores(SupportPermissions::for(true, SupportPermissions::AREAS));
    expect(array_values(array_intersect($todas, $valores(SupportPermissions::NUNCA))))->toBe([]);
    $osEscrita = [Permission::ServiceOrderCreate, Permission::ServiceOrderAssign, Permission::ServiceOrderCancel, Permission::DiagnosisRecord,
        Permission::RepairRecord, Permission::QuoteDraft, Permission::QuoteSend, Permission::QuoteRecordDecision, Permission::QuoteRevise,
        Permission::AttachmentUpload, Permission::PaymentRefund, Permission::WarrantyReturnOpen, Permission::WarrantyCoverageDecide];
    expect(array_values(array_intersect($todas, $valores($osEscrita))))->toBe([])
        ->and(SupportPermissions::for(false, []))->not->toContain(Permission::StockRecord)->not->toContain(Permission::CustomersView)
        ->and(SupportPermissions::for(false, ['customers']))->toContain(Permission::CustomersView);
});

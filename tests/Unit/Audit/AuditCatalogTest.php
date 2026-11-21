<?php

use App\Domain\Audit\Enums\SecurityEventType;
use App\Domain\AuditTrail\AuditLabels;
use App\Domain\AuditTrail\Enums\AuditAction;
use App\Domain\ServiceOrders\Enums\ServiceOrderEventType;

// SEC-026 (lote 6.3): o catalogo "Onde cada registro fica" do SECURITY_BASELINE e o codigo dizem a mesma coisa.
/** @return array<string, list<string>> tabela => tipos citados no catalogo */
function catalogoDeAuditoria(): array
{
    $doc = (string) file_get_contents(dirname(__DIR__, 3).'/docs/SECURITY_BASELINE.md');
    preg_match('/### Onde cada registro fica.*?(?=\n### )/s', $doc, $secao);
    $tipos = [];
    foreach (explode("\n", $secao[0] ?? '') as $linha) {
        if (preg_match('/^\| [^|]+ \| (security_events|service_order_events|audit_entries) \| (.+) \|$/', $linha, $m) === 1) {
            preg_match_all('/`([a-z_]+)`/', explode('(', $m[2])[0], $t);
            $tipos[$m[1]] = array_merge($tipos[$m[1]] ?? [], $t[1]);
        }
    }

    return $tipos;
}

it('todo tipo de security_events e de service_order_events esta no catalogo, e o catalogo nao cita tipo inexistente', function () {
    $catalogo = catalogoDeAuditoria();
    $seguranca = array_map(fn (SecurityEventType $t) => $t->value, SecurityEventType::cases());
    $os = array_map(fn (ServiceOrderEventType $t) => $t->value, ServiceOrderEventType::cases());
    sort($seguranca);
    sort($os);
    $docSeg = $catalogo['security_events'] ?? [];
    $docOs = $catalogo['service_order_events'] ?? [];
    sort($docSeg);
    sort($docOs);

    expect($docSeg)->toBe($seguranca)->and($docOs)->toBe($os);
});

it('D-55: toda acao de audit_entries esta no catalogo e toda acao do catalogo existe', function () {
    $doc = catalogoDeAuditoria()['audit_entries'] ?? [];
    $codigo = array_map(fn (AuditAction $a) => $a->value, AuditAction::cases());
    sort($doc);
    sort($codigo);

    expect($doc)->toBe($codigo);
});

it('D-55: a tela Auditoria tem nome em portugues para todo tipo de evento de seguranca e de OS', function () {
    expect(AuditLabels::securityTypes())->toEqualCanonicalizing(array_map(fn (SecurityEventType $t) => $t->value, SecurityEventType::cases()))
        ->and(AuditLabels::serviceOrderTypes())->toEqualCanonicalizing(array_map(fn (ServiceOrderEventType $t) => $t->value, ServiceOrderEventType::cases()));
});

it('D-55: cliente nunca guarda valor na auditoria, so o nome do campo', function () {
    foreach ([AuditAction::CustomerCreated, AuditAction::CustomerUpdated] as $a) {
        expect($a->valueFields())->toBe([])->and($a->nameOnlyFields())->toContain('name', 'phone');
    }
    expect(AuditAction::StoreSettingsUpdated->valueFields())->not->toContain('tax_id')->not->toContain('legal_name');
});

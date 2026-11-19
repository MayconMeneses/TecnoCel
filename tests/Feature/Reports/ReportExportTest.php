<?php

use App\Domain\Identity\Enums\Role;
use App\Domain\Reports\Period;
use App\Domain\Reports\StoreReport;
use Tests\Support\AuthFixture as A;
use Tests\Support\CustomerFixture as C;
use Tests\Support\FinanceFixture as M;
use Tests\Support\ReportFixture as RF;
use Tests\Support\RlsFixture as F;
use Tests\Support\RoleFixture as R;
use Tests\Support\TransitionFixture as X;

// Lote 5.3 (D-29, R-6; PERMISSIONS_MATRIX): CSV so com report.export e senha recente; cada exportacao registrada;
// texto livre nao vira formula na planilha; so a loja do usuario.
beforeEach(function () {
    A::isolarCache();
    R::senhaRecente();
    $this->ano = random_int(2200, 2900);
});

afterEach(fn () => $this->travelBack());

/** @return array<string, string> */
function exportarMes(int $ano, int $mes): array
{
    return ['tipo' => 'mes', 'ano' => (string) $ano, 'mes' => (string) $mes];
}

it('exporta o CSV do mes com os numeros da camada Reports, cabecalhos de download e o evento registrado', function () {
    $admin = X::admin();
    $this->travelTo(RF::local("{$this->ano}-11-10 10:00"));
    $os = RF::concluida($admin, 'troca de conector '.RF::sufixo());
    M::pagar($admin, $os, '120,00');
    $r = F::em(F::LOJA_A, fn () => StoreReport::build(Period::month($this->ano, 11)));
    $antes = count(A::eventos(F::LOJA_A, 'export_generated'));

    $this->travelBack();   // a confirmacao de senha do Laravel usa o relogio do teste
    C::como($admin);
    $resp = $this->get(route('relatorios.exportar', exportarMes($this->ano, 11)))->assertOk();
    $csv = (string) $resp->getContent();
    $pix = str_replace('.', ',', $r->receipts['pix']->toDecimalString());

    expect($resp->headers->get('Content-Type'))->toBe('text/csv; charset=UTF-8')
        ->and($resp->headers->get('Content-Disposition'))->toBe("attachment; filename=\"relatorio-{$this->ano}-11.csv\"")
        ->and($resp->headers->get('Cache-Control'))->toContain('no-store')
        ->and($resp->headers->get('X-Content-Type-Options'))->toBe('nosniff')
        ->and(str_starts_with($csv, "\u{FEFF}Seção;Indicador;Valor\r\n"))->toBeTrue()
        ->and($csv)->toContain("Financeiro (R$);Recebido por Pix;$pix\r\n")
        ->and($csv)->toContain('Ordens de serviço;OS concluídas (primeira conclusão);'.$r->counts['completed']."\r\n")
        ->and($csv)->toContain("Período;Novembro de {$this->ano};{$this->ano}-11-01 a {$this->ano}-11-30");

    $eventos = A::eventos(F::LOJA_A, 'export_generated');
    $ultimo = $eventos[count($eventos) - 1];
    $ctx = json_decode((string) $ultimo->context, true);
    expect(count($eventos))->toBe($antes + 1)
        ->and((int) $ultimo->user_id)->toBe($admin->id)
        ->and($ctx)->toEqual(['report' => 'indicadores', 'kind' => 'mes', 'first_day' => "{$this->ano}-11-01", 'last_day' => "{$this->ano}-11-30"]);
});

it('texto que comeca como formula sai neutralizado e entre aspas quando precisa', function () {
    $admin = X::admin();
    $this->travelTo(RF::local("{$this->ano}-11-10 10:00"));
    $sufixo = RF::sufixo();
    RF::concluida($admin, "=hyperlink(\"http://exemplo.invalid\";\"x\") $sufixo");
    RF::concluida($admin, "@soma $sufixo");

    $this->travelBack();   // a confirmacao de senha do Laravel usa o relogio do teste
    C::como($admin);
    $csv = (string) $this->get(route('relatorios.exportar', exportarMes($this->ano, 11)))->assertOk()->getContent();

    expect($csv)->toContain("Serviços realizados (itens);\"'=hyperlink(\"\"http://exemplo.invalid\"\";\"\"x\"\") $sufixo\";1\r\n")
        ->and($csv)->toContain("Serviços realizados (itens);'@soma $sufixo;1\r\n")
        ->and($csv)->not->toContain(';=hyperlink')->and($csv)->not->toContain(';@soma');
});

it('sem senha recente vai para a confirmacao e nao exporta nem registra', function () {
    $admin = X::admin();
    $antes = count(A::eventos(F::LOJA_A, 'export_generated'));

    C::como($admin);
    $this->withSession(['auth.password_confirmed_at' => time() - 100000])
        ->get(route('relatorios.exportar', exportarMes($this->ano, 11)))->assertRedirect(route('password.confirm'));

    expect(count(A::eventos(F::LOJA_A, 'export_generated')))->toBe($antes);
});

it('atendente e tecnico recebem 403; periodo invalido responde 422; nada e registrado', function () {
    $antes = count(A::eventos(F::LOJA_A, 'export_generated'));
    foreach ([R::usuario([Role::Attendant], mfa: false), X::tecnico()] as $u) {
        C::como($u);
        $this->get(route('relatorios.exportar', exportarMes($this->ano, 11)))->assertForbidden();
    }
    C::como(X::admin());
    $this->get(route('relatorios.exportar', ['tipo' => 'periodo', 'de' => '2026-11-20', 'ate' => '2026-11-10']))->assertStatus(422);
    $this->get(route('relatorios.exportar', ['tipo' => 'mes', 'ano' => '2026', 'mes' => '13']))->assertStatus(422);

    expect(count(A::eventos(F::LOJA_A, 'export_generated')))->toBe($antes);
});

it('G5-03: o CSV da loja A nao traz servico nem valor lancado na loja B', function () {
    $adminB = X::admin(F::LOJA_B);
    $this->travelTo(RF::local("{$this->ano}-11-10 10:00"));
    $servicoB = 'servico so da loja b '.RF::sufixo();
    RF::concluida($adminB, $servicoB, F::LOJA_B);
    $rA = F::em(F::LOJA_A, fn () => StoreReport::build(Period::month($this->ano, 11)));

    $this->travelBack();   // a confirmacao de senha do Laravel usa o relogio do teste
    C::como(X::admin());
    $csvA = (string) $this->get(route('relatorios.exportar', exportarMes($this->ano, 11)))->assertOk()->getContent();
    C::como($adminB);
    $csvB = (string) $this->get(route('relatorios.exportar', exportarMes($this->ano, 11)))->assertOk()->getContent();

    expect($csvA)->not->toContain($servicoB)->and($csvB)->toContain($servicoB)
        ->and($csvA)->toContain('Ordens de serviço;OS concluídas (primeira conclusão);'.$rA->counts['completed']."\r\n");
});

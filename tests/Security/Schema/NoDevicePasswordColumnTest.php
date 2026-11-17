<?php

use App\Domain\ServiceOrders\Data\IntakeData;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\Support\RlsFixture as F;
use Tests\Support\ServiceOrderFixture as S;

// OS-001, D-06: nunca guardar senha, PIN ou padrao de desbloqueio do aparelho. So o indicador lock_access_status.
const PADRAO_COLUNA_PROIBIDA = '/(senha|passw|passcode|passphrase|pin(_|$)|pattern|padrao|unlock_code|lock_code|secret|credential)/i';

it('nenhuma coluna de service_orders guarda senha ou padrao do aparelho', function () {
    $colunas = collect(DB::select("select column_name from information_schema.columns where table_schema = 'public' and table_name = 'service_orders'"))->pluck('column_name')->all();

    expect($colunas)->not->toBeEmpty()->toContain('lock_access_status');
    foreach ($colunas as $coluna) {
        expect(preg_match(PADRAO_COLUNA_PROIBIDA, $coluna))->toBe(0, "coluna suspeita: {$coluna}");
    }
});

it('em nenhuma tabela de dados de loja existe coluna de senha de aparelho (users.password fica de fora)', function () {
    $colunas = DB::select(<<<'SQL'
        select table_name, column_name from information_schema.columns
        where table_schema = 'public' and table_name in ('service_orders', 'customers', 'store_settings')
        SQL);

    foreach ($colunas as $c) {
        expect(preg_match(PADRAO_COLUNA_PROIBIDA, $c->column_name))->toBe(0, "{$c->table_name}.{$c->column_name}");
    }
});

it('o indicador de desbloqueio so aceita os tres valores do schema (nada de texto livre com senha)', function () {
    $ator = S::atendente();
    $os = S::criar(F::LOJA_A, [], null, $ator);

    foreach (['1234', 'senha: 0000', 'padrao Z'] as $valor) {
        expect(fn () => F::em(F::LOJA_A, fn () => DB::table('service_orders')->where('id', $os->id)->update(['lock_access_status' => $valor])))
            ->toThrow(QueryException::class, 'service_orders_lock_access_check');
    }
});

it('o modelo e os dados de recebimento nao expoem atributo de senha', function () {
    $propriedades = array_map(fn (ReflectionProperty $p) => $p->getName(), (new ReflectionClass(IntakeData::class))->getProperties());

    expect($propriedades)->not->toBeEmpty();
    foreach ($propriedades as $nome) {
        expect(preg_match(PADRAO_COLUNA_PROIBIDA, $nome))->toBe(0, "IntakeData::{$nome}");
    }
    $modelo = (string) file_get_contents(dirname(__DIR__, 3).'/app/Domain/ServiceOrders/Models/ServiceOrder.php');
    expect(preg_match('/@property[^\n]*\$(\w*(senha|passw|pattern|padrao|pin)\w*)/i', $modelo))->toBe(0);
});

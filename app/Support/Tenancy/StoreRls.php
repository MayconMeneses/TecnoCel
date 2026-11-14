<?php

namespace App\Support\Tenancy;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Helper de migration: aplica a politica padrao de RLS (padroes P1/P4 de DATABASE_SCHEMA.md) a uma tabela
 * de loja. Roda como tecnocel_owner (conexao das migrations). ENABLE + FORCE: o dono tambem e filtrado.
 */
final class StoreRls
{
    public const POLICY = 'store_isolation';

    /** Expressao do contexto: vazio ou ausente vira NULL e a comparacao e falsa (falha fechado). */
    public const CONTEXT = "(SELECT NULLIF(current_setting('app.store_id', true), '')::bigint)";

    /**
     * @param  bool  $nullableStoreId  P4: store_id anulavel; WITH CHECK aceita linha orfa (store_id nulo).
     */
    public static function apply(string $table, bool $nullableStoreId = false): void
    {
        self::assertName($table);
        $ctx = self::CONTEXT;
        $check = $nullableStoreId ? "store_id IS NULL OR store_id = {$ctx}" : "store_id = {$ctx}";

        DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
        DB::statement("ALTER TABLE {$table} FORCE ROW LEVEL SECURITY");
        DB::statement('CREATE POLICY '.self::POLICY." ON {$table} USING (store_id = {$ctx}) WITH CHECK ({$check})");
    }

    public static function remove(string $table): void
    {
        self::assertName($table);
        DB::statement('DROP POLICY IF EXISTS '.self::POLICY." ON {$table}");
        DB::statement("ALTER TABLE {$table} NO FORCE ROW LEVEL SECURITY");
        DB::statement("ALTER TABLE {$table} DISABLE ROW LEVEL SECURITY");
    }

    private static function assertName(string $table): void
    {
        if (preg_match('/^[a-z_][a-z0-9_]*$/', $table) !== 1) {
            throw new InvalidArgumentException('Nome de tabela invalido para RLS.');
        }
    }
}

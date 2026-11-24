<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// D-54: excluir cliente. O app passa a poder apagar cliente, mas so o que ja foi anonimizado (anonymized_at preenchido)
// e sem OS, mensagem ou consentimento ligados (as FKs barram). Assim nenhum DELETE apaga cliente em uso, nem por engano
// no codigo: a Action anonimiza primeiro e so entao apaga o cliente sem historico. Quem tem historico fica anonimizado.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION tg_customers_delete_only_anonymized() RETURNS trigger
            LANGUAGE plpgsql SET search_path = pg_catalog, pg_temp AS $$
            BEGIN
                IF OLD.anonymized_at IS NULL THEN
                    RAISE EXCEPTION 'cliente so pode ser apagado depois de anonimizado (id %)', OLD.id;
                END IF;
                RETURN OLD;
            END $$
            SQL);
        DB::statement('CREATE TRIGGER customers_delete_only_anonymized BEFORE DELETE ON customers FOR EACH ROW EXECUTE FUNCTION tg_customers_delete_only_anonymized()');
        DB::statement('CREATE TRIGGER customers_no_truncate BEFORE TRUNCATE ON customers FOR EACH STATEMENT EXECUTE FUNCTION tg_customers_delete_only_anonymized()');
        DB::statement('GRANT DELETE ON customers TO tecnocel_app');
        DB::statement('REVOKE TRUNCATE ON customers FROM tecnocel_app');
    }

    public function down(): void
    {
        DB::statement('REVOKE DELETE ON customers FROM tecnocel_app');
        DB::statement('DROP TRIGGER IF EXISTS customers_no_truncate ON customers');
        DB::statement('DROP TRIGGER IF EXISTS customers_delete_only_anonymized ON customers');
        DB::statement('DROP FUNCTION IF EXISTS tg_customers_delete_only_anonymized()');
    }
};

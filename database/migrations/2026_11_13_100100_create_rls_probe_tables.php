<?php

use App\Support\Tenancy\StoreRls;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Tabelas-sonda da RLS, criadas SOMENTE no banco de teste (tecnocel_test). A credencial do dono nao existe
// no contexto dos testes, entao quem as cria e o servico migrate (tecnocel_owner). Nao sao tabelas de negocio.
return new class extends Migration
{
    private function bancoDeTeste(): bool
    {
        return DB::connection()->getDatabaseName() === 'tecnocel_test';
    }

    public function up(): void
    {
        if (! $this->bancoDeTeste()) {
            return;
        }

        DB::statement(<<<'SQL'
            CREATE TABLE rls_probes (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                store_id bigint NOT NULL,
                label varchar(60) NOT NULL,
                CONSTRAINT rls_probes_store_id_id_unique UNIQUE (store_id, id)
            )
            SQL);
        DB::statement(<<<'SQL'
            CREATE TABLE rls_probe_children (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                store_id bigint NOT NULL,
                probe_id bigint NOT NULL,
                CONSTRAINT rls_probe_children_probe_fk FOREIGN KEY (store_id, probe_id)
                    REFERENCES rls_probes (store_id, id)
            )
            SQL);
        foreach (['rls_probes', 'rls_probe_children'] as $tabela) {
            StoreRls::apply($tabela);
            // TRUNCATE so existe aqui para a suite limpar a sonda entre testes (nao e tabela de negocio).
            DB::statement("GRANT SELECT, INSERT, UPDATE, DELETE, TRUNCATE ON {$tabela} TO tecnocel_app");
        }
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS rls_probe_children, rls_probes');
    }
};

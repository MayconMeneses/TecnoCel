<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Privilegios explicitos do tecnocel_app (negar por padrao; sem ALTER DEFAULT PRIVILEGES).
// Mapa: docs/database/07-papeis-rls-funcoes.md, secao 2 (classes "Plataforma" e "Plataforma limitada").
return new class extends Migration
{
    private const FULL = ['sessions', 'jobs', 'job_batches', 'cache', 'cache_locks'];

    public function up(): void
    {
        DB::statement('GRANT SELECT ON migrations TO tecnocel_app');
        foreach (self::FULL as $tabela) {
            DB::statement("GRANT SELECT, INSERT, UPDATE, DELETE ON {$tabela} TO tecnocel_app");
        }
        DB::statement('GRANT SELECT, INSERT, DELETE ON failed_jobs TO tecnocel_app');
        DB::statement('GRANT USAGE, SELECT ON SEQUENCE jobs_id_seq, failed_jobs_id_seq TO tecnocel_app');
    }

    public function down(): void
    {
        DB::statement('REVOKE ALL ON migrations, sessions, jobs, job_batches, cache, cache_locks, failed_jobs FROM tecnocel_app');
        DB::statement('REVOKE ALL ON SEQUENCE jobs_id_seq, failed_jobs_id_seq FROM tecnocel_app');
    }
};

<?php

use App\Support\Tenancy\StoreRls;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// D-68: lembrete de fechamento do mes no painel. Guarda so quem fechou o lembrete de qual mes (o "x"), por loja e com
// RLS; somente insercao. Sem linha, o lembrete aparece a partir do dia 1 para quem ve relatorios.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE TABLE month_close_dismissals (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                store_id bigint NOT NULL REFERENCES stores (id),
                user_id bigint NOT NULL,
                month date NOT NULL,
                created_at timestamptz NOT NULL DEFAULT now(),
                CONSTRAINT month_close_dismissals_store_id_id_unique UNIQUE (store_id, id),
                CONSTRAINT month_close_dismissals_unique UNIQUE (store_id, user_id, month),
                CONSTRAINT month_close_dismissals_first_day_check CHECK (extract(day FROM month) = 1),
                CONSTRAINT month_close_dismissals_user_fk FOREIGN KEY (store_id, user_id) REFERENCES users (store_id, id)
            )');
        StoreRls::apply('month_close_dismissals');
        DB::statement('GRANT SELECT, INSERT ON month_close_dismissals TO tecnocel_app');
        DB::statement('REVOKE UPDATE, DELETE, TRUNCATE ON month_close_dismissals FROM tecnocel_app');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS month_close_dismissals');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Decisao do dono (2026-11-29, muda a D-70): a senha de desbloqueio fica guardada, criptografada, ate o fim da
// garantia, para o retorno em garantia. O gatilho deixa de apagar na entrega e so apaga no cancelamento; a eliminacao
// depois da garantia e do retention:purge (mesmo prazo das fotos, PhotoRetention). Funcao comum, sem SECURITY DEFINER.
return new class extends Migration
{
    public function up(): void
    {
        $this->gatilho("NEW.status = 'cancelado'");
    }

    public function down(): void
    {
        $this->gatilho("NEW.status IN ('entregue', 'cancelado')");
    }

    private function gatilho(string $condicao): void
    {
        DB::statement(<<<SQL
            CREATE OR REPLACE FUNCTION tg_forget_unlock_secret() RETURNS trigger
            LANGUAGE plpgsql SET search_path = pg_catalog, pg_temp AS \$\$
            BEGIN
                IF {$condicao} AND OLD.status IS DISTINCT FROM NEW.status THEN
                    DELETE FROM public.service_order_unlock_secrets WHERE store_id = NEW.store_id AND service_order_id = NEW.id;
                END IF;
                RETURN NEW;
            END \$\$
            SQL);
    }
};

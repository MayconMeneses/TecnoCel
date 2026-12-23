<?php

use App\Support\Tenancy\StoreRls;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * D-101: assinatura do cliente no comprovante de entrada, uma por OS. A imagem vai criptografada na propria linha (entra
 * no backup do banco). Depois de gravada nao muda: a unica alteracao aceita e a retencao apagar o nome e a imagem.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE service_order_signatures (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                store_id bigint NOT NULL REFERENCES stores (id),
                service_order_id bigint NOT NULL,
                signer_name varchar(120),
                signature_sealed text,
                signature_sha256 char(64) NOT NULL,
                recorded_by_user_id bigint NOT NULL,
                signed_at timestamptz NOT NULL DEFAULT now(),
                purged_at timestamptz,
                CONSTRAINT service_order_signatures_store_id_id_unique UNIQUE (store_id, id),
                CONSTRAINT service_order_signatures_order_unique UNIQUE (store_id, service_order_id),
                CONSTRAINT service_order_signatures_content_check CHECK (
                    (purged_at IS NULL AND signature_sealed IS NOT NULL AND char_length(trim(signer_name)) >= 2 AND signer_name IS NOT NULL)
                    OR (purged_at IS NOT NULL AND signature_sealed IS NULL AND signer_name IS NULL)
                ),
                CONSTRAINT service_order_signatures_order_fk FOREIGN KEY (store_id, service_order_id) REFERENCES service_orders (store_id, id),
                CONSTRAINT service_order_signatures_recorder_fk FOREIGN KEY (store_id, recorded_by_user_id) REFERENCES users (store_id, id)
            )
            SQL);
        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION tg_service_order_signature_immutable() RETURNS trigger
            LANGUAGE plpgsql SET search_path = pg_catalog, pg_temp AS $$
            BEGIN
                IF OLD.purged_at IS NOT NULL OR NEW.purged_at IS NULL THEN
                    RAISE EXCEPTION 'assinatura da OS nao muda: so a retencao apaga (id %)', OLD.id;
                END IF;
                RETURN NEW;
            END $$
            SQL);
        DB::statement('CREATE TRIGGER service_order_signatures_immutable BEFORE UPDATE ON service_order_signatures FOR EACH ROW EXECUTE FUNCTION tg_service_order_signature_immutable()');
        StoreRls::apply('service_order_signatures');
        DB::statement('REVOKE UPDATE, DELETE, TRUNCATE ON service_order_signatures FROM tecnocel_app');
        DB::statement('GRANT SELECT, INSERT, UPDATE (signer_name, signature_sealed, purged_at) ON service_order_signatures TO tecnocel_app');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS service_order_signatures');
        DB::statement('DROP FUNCTION IF EXISTS tg_service_order_signature_immutable()');
    }
};

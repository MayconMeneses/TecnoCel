<?php

use App\Support\Tenancy\StoreRls;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// service_order_attachments (P1, remocao logica): metadados das fotos da OS (OS-007, SEC-014, SEC-015, SEC-M03).
// docs/database/03-ordens-servico.md. O arquivo fica em disco privado; aqui so o caminho sorteado e o resumo.
// tecnocel_app: SELECT, INSERT e UPDATE so das tres colunas de remocao; sem DELETE. Remocao fisica = job de retencao (G-16, pendente).
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE service_order_attachments (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                store_id bigint NOT NULL REFERENCES stores (id),
                public_id uuid NOT NULL DEFAULT gen_random_uuid(),
                service_order_id bigint NOT NULL,
                kind text NOT NULL,
                storage_key varchar(200) NOT NULL,
                mime_type text NOT NULL,
                size_bytes integer NOT NULL,
                width integer NOT NULL,
                height integer NOT NULL,
                sha256 char(64) NOT NULL,
                uploaded_by_user_id bigint NOT NULL,
                created_at timestamptz NOT NULL DEFAULT now(),
                deleted_at timestamptz NULL,
                deleted_by_user_id bigint NULL,
                deleted_reason varchar(200) NULL,
                CONSTRAINT service_order_attachments_store_id_id_unique UNIQUE (store_id, id),
                CONSTRAINT service_order_attachments_public_id_unique UNIQUE (public_id),
                CONSTRAINT service_order_attachments_storage_key_unique UNIQUE (storage_key),
                CONSTRAINT service_order_attachments_kind_check CHECK (kind IN ('intake', 'execution', 'delivery')),
                CONSTRAINT service_order_attachments_mime_check CHECK (mime_type IN ('image/jpeg', 'image/png', 'image/webp')),
                CONSTRAINT service_order_attachments_size_check CHECK (size_bytes BETWEEN 1 AND 10485760),
                CONSTRAINT service_order_attachments_dimensions_check CHECK (width BETWEEN 1 AND 12000 AND height BETWEEN 1 AND 12000),
                CONSTRAINT service_order_attachments_sha256_check CHECK (sha256 ~ '^[0-9a-f]{64}$'),
                CONSTRAINT service_order_attachments_deleted_check CHECK (
                    (deleted_at IS NULL AND deleted_by_user_id IS NULL AND deleted_reason IS NULL)
                    OR (deleted_at IS NOT NULL AND deleted_by_user_id IS NOT NULL AND deleted_reason IS NOT NULL AND char_length(trim(deleted_reason)) >= 1)
                ),
                CONSTRAINT service_order_attachments_order_fk FOREIGN KEY (store_id, service_order_id) REFERENCES service_orders (store_id, id),
                CONSTRAINT service_order_attachments_uploader_fk FOREIGN KEY (store_id, uploaded_by_user_id) REFERENCES users (store_id, id),
                CONSTRAINT service_order_attachments_deleter_fk FOREIGN KEY (store_id, deleted_by_user_id) REFERENCES users (store_id, id)
            )
            SQL);
        DB::statement('CREATE INDEX service_order_attachments_order_idx ON service_order_attachments (store_id, service_order_id, created_at) WHERE deleted_at IS NULL');

        StoreRls::apply('service_order_attachments');

        DB::statement('GRANT SELECT, INSERT ON service_order_attachments TO tecnocel_app');
        DB::statement('GRANT UPDATE (deleted_at, deleted_by_user_id, deleted_reason) ON service_order_attachments TO tecnocel_app');
        DB::statement('REVOKE DELETE, TRUNCATE ON service_order_attachments FROM tecnocel_app');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS service_order_attachments');
    }
};

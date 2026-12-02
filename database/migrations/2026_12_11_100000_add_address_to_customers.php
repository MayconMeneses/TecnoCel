<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// D-73: endereco opcional do cliente (pedido do dono, util no fiado). Texto livre de ate 300 caracteres; apagado na
// exclusao do cliente (DeleteCustomer). CPF continua fora do cadastro.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE customers ADD COLUMN address varchar(300) NULL');
        DB::statement('ALTER TABLE customers ADD CONSTRAINT customers_address_check CHECK (address IS NULL OR char_length(trim(address)) >= 3)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE customers DROP COLUMN address');
    }
};

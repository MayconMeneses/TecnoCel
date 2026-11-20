<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// D-43 (resolve G-13): garantia legal de 90 dias decidida pelo dono em 2026-11-20 (CDC art. 26, II: servico duravel;
// texto conferido no Planalto na mesma data). Marco inicial na retirada do aparelho: o art. 26, par. 1, conta do termino
// do servico, e a retirada nunca vem antes dele, entao o prazo do cliente nunca fica menor que o da lei. Vale para
// toda entrega (vigencia desde 2000-01-01). A tabela e somente insercao (gatilho); so a volta da migration apaga a linha.
return new class extends Migration
{
    private const VIGENCIA = '2000-01-01';

    public function up(): void
    {
        DB::table('warranty_legal_parameters')->insertOrIgnore([
            'effective_from' => self::VIGENCIA,
            'legal_days' => 90,
            'start_basis' => 'pickup',
            'legal_review_ref' => 'D-43: decisão do dono em 2026-11-20 (CDC art. 26, II e §1º); marco na retirada, mais favorável ao consumidor',
        ]);
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE warranty_legal_parameters DISABLE TRIGGER USER');
        DB::table('warranty_legal_parameters')->where('effective_from', self::VIGENCIA)->delete();
        DB::statement('ALTER TABLE warranty_legal_parameters ENABLE TRIGGER USER');
    }
};

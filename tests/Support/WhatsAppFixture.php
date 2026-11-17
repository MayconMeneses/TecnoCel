<?php

namespace Tests\Support;

use App\Domain\WhatsApp\Enums\TemplateCategory;
use App\Domain\WhatsApp\Enums\TemplatePurpose;
use App\Domain\WhatsApp\Models\WhatsAppAccount;
use App\Domain\WhatsApp\Models\WhatsAppTemplate;
use Illuminate\Support\Facades\DB;

/**
 * Contas e templates sinteticos por loja. Token ficticio e reconhecivel, para testar vazamento.
 * O banco de teste nao e limpo entre execucoes e o app nao tem DELETE: conta() reaproveita a conta da loja
 * (uma por loja) e a repoe ao estado padrao; contaNova() sempre insere (para testar as unicidades).
 */
final class WhatsAppFixture
{
    public const TOKEN = 'EAAG-TOKEN-FICTICIO-DE-TESTE-9f3a';

    /** @return array<string, mixed> */
    private static function padrao(): array
    {
        return [
            'waba_id' => (string) random_int(100000000, 999999999),
            'phone_number_id' => (string) random_int(100000000000, 999999999999),
            'display_phone' => '+55 85 99999-0000',
            'access_token' => self::TOKEN,
            'status' => 'active',
            'quality_rating' => 'unknown',
            'real_sending_enabled' => false,
        ];
    }

    /** @param  array<string, mixed>  $atributos */
    public static function conta(int $loja = RlsFixture::LOJA_A, array $atributos = []): WhatsAppAccount
    {
        return RlsFixture::em($loja, function () use ($atributos): WhatsAppAccount {
            $c = WhatsAppAccount::query()->first() ?? new WhatsAppAccount;
            $c->forceFill(array_merge(self::padrao(), $atributos))->save();

            return $c;
        });
    }

    /** @param  array<string, mixed>  $atributos */
    public static function contaNova(int $loja, array $atributos = []): WhatsAppAccount
    {
        return RlsFixture::em($loja, function () use ($atributos): WhatsAppAccount {
            $c = new WhatsAppAccount;
            $c->forceFill(array_merge(self::padrao(), $atributos))->save();

            return $c;
        });
    }

    /**
     * Template novo; se nasce APPROVED, rebaixa o aprovado anterior da finalidade (indice unico parcial).
     *
     * @param  array<string, mixed>  $atributos
     */
    public static function template(WhatsAppAccount $conta, array $atributos = []): WhatsAppTemplate
    {
        return RlsFixture::em($conta->store_id, function () use ($conta, $atributos): WhatsAppTemplate {
            $dados = array_merge([
                'whatsapp_account_id' => $conta->id,
                'purpose' => TemplatePurpose::QuoteReady,
                'meta_name' => 'orcamento_pronto_'.bin2hex(random_bytes(3)),
                'category' => TemplateCategory::Utility,
            ], $atributos);
            if (($dados['status'] ?? null) === 'APPROVED') {
                $finalidade = $dados['purpose'] instanceof TemplatePurpose ? $dados['purpose']->value : $dados['purpose'];
                DB::table('whatsapp_templates')->where('whatsapp_account_id', $conta->id)->where('purpose', $finalidade)->where('status', 'APPROVED')->update(['status' => 'PAUSED']);
            }
            $t = new WhatsAppTemplate;
            $t->forceFill($dados)->save();

            return $t;
        });
    }
}

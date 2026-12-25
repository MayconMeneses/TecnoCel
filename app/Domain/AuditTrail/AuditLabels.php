<?php

namespace App\Domain\AuditTrail;

/** Nomes em portugues dos registros que a tela Auditoria mostra (D-55). Codigo desconhecido aparece como esta. */
final class AuditLabels
{
    private const SEGURANCA = [
        'login_succeeded' => 'Entrou no sistema', 'login_failed' => 'Tentativa de entrada recusada', 'login_throttled' => 'Entradas bloqueadas por excesso',
        'logout' => 'Saiu do sistema', 'suspended_store_blocked' => 'Acesso de loja suspensa bloqueado',
        'mfa_challenged' => 'Código de verificação pedido', 'mfa_failed' => 'Código de verificação errado', 'mfa_enabled' => 'Verificação em duas etapas ativada',
        'mfa_confirmed' => 'Verificação em duas etapas confirmada', 'mfa_disabled' => 'Verificação em duas etapas desativada',
        'mfa_recovery_code_used' => 'Código de recuperação usado', 'mfa_recovery_codes_generated' => 'Códigos de recuperação gerados',
        'password_changed' => 'Senha trocada', 'role_granted' => 'Papel concedido', 'role_revoked' => 'Papel retirado', 'user_created' => 'Usuário criado',
        'user_deactivated' => 'Usuário desativado', 'user_deleted' => 'Usuário excluído', 'user_mfa_reset' => 'Verificação em duas etapas redefinida', 'user_mfa_reset_by_operator' => 'Verificação redefinida pela plataforma',
        'user_password_reset' => 'Senha redefinida', 'store_admin_created' => 'Administrador da loja criado', 'store_created' => 'Loja criada',
        'store_suspended' => 'Loja suspensa', 'store_reactivated' => 'Loja reativada', 'store_listed' => 'Lojas listadas pela plataforma',
        'store_warranty_terms_changed' => 'Termo de garantia alterado', 'store_after_sales_toggled' => 'Pós-venda ligado ou desligado',
        'store_order_labels_changed' => 'Etiqueta com QR Code alterada',
        'attachment_downloaded' => 'Foto baixada', 'export_generated' => 'Relatório exportado', 'webhook_invalid' => 'Aviso do WhatsApp recusado',
        'csp_violation' => 'Bloqueio de conteúdo na página', 'security_alert_raised' => 'Alerta de segurança', 'retention_purged' => 'Dados vencidos eliminados',
        'unlock_secret_viewed' => 'Senha de desbloqueio vista', 'store_provisioned' => 'Loja cadastrada pelo Master', 'login_activated' => 'Administrador criou a senha pelo link',
        'store_provision_resent' => 'Cadastro reenviado pelo Master', 'store_deleted' => 'Loja excluída pelo Master', 'login_email_released' => 'E-mail de outra loja liberado pelo Master',
        'platform_request_rejected' => 'Pedido do Master recusado',
        'support_session_started' => 'Suporte entrou na loja', 'support_session_ended' => 'Suporte saiu da loja',
        'support_entry_rejected' => 'Entrada de suporte recusada', 'support_write_refused' => 'Alteração do suporte recusada',
    ];

    private const ORDEM = [
        'created' => 'OS aberta', 'assigned' => 'Técnico atribuído', 'status_changed' => 'Etapa mudou', 'diagnosis_saved' => 'Diagnóstico registrado',
        'quote_sent' => 'Orçamento enviado', 'quote_approved' => 'Orçamento aprovado', 'quote_refused' => 'Orçamento recusado', 'quote_revised' => 'Orçamento revisado',
        'payment_recorded' => 'Pagamento registrado', 'refund_recorded' => 'Estorno registrado', 'adjustment_recorded' => 'Ajuste de cobrança',
        'cost_recorded' => 'Custo registrado', 'cost_voided' => 'Custo anulado', 'delivered' => 'Aparelho entregue', 'attachment_added' => 'Foto anexada',
        'attachment_removed' => 'Foto removida', 'warranty_claim_opened' => 'Retorno em garantia aberto', 'delivery_scheduled' => 'Entrega marcada',
    ];

    public static function security(string $tipo): string
    {
        return self::SEGURANCA[$tipo] ?? $tipo;
    }

    public static function serviceOrder(string $tipo): string
    {
        return self::ORDEM[$tipo] ?? $tipo;
    }

    /** @return list<string> */
    public static function securityTypes(): array
    {
        return array_keys(self::SEGURANCA);
    }

    /** @return list<string> */
    public static function serviceOrderTypes(): array
    {
        return array_keys(self::ORDEM);
    }
}

<?php

namespace App\Domain\Audit\Enums;

/** Catalogo de tipos de security_events (cresce a cada lote; formato ^[a-z_.]+$ garantido por CHECK). */
enum SecurityEventType: string
{
    case StoreCreated = 'store_created';
    case StoreSuspended = 'store_suspended';
    case StoreReactivated = 'store_reactivated';
    case StoreListed = 'store_listed';
    case SuspendedStoreBlocked = 'suspended_store_blocked';
    case LoginSucceeded = 'login_succeeded';
    case LoginFailed = 'login_failed';
    case LoginThrottled = 'login_throttled';
    case Logout = 'logout';
    case MfaChallenged = 'mfa_challenged';
    case MfaFailed = 'mfa_failed';
    case MfaEnabled = 'mfa_enabled';
    case MfaConfirmed = 'mfa_confirmed';
    case MfaDisabled = 'mfa_disabled';
    case MfaRecoveryCodeUsed = 'mfa_recovery_code_used';
    case MfaRecoveryCodesGenerated = 'mfa_recovery_codes_generated';
    case PasswordChanged = 'password_changed';
    case CspViolation = 'csp_violation';
    case RoleGranted = 'role_granted';
    case RoleRevoked = 'role_revoked';
    case UserCreated = 'user_created';
    case UserDeactivated = 'user_deactivated';
    case UserDeleted = 'user_deleted';
    case UserMfaReset = 'user_mfa_reset';
    case UserMfaResetByOperator = 'user_mfa_reset_by_operator';
    case UserPasswordReset = 'user_password_reset';
    case StoreAdminCreated = 'store_admin_created';
    case WebhookInvalid = 'webhook_invalid';
    case AttachmentDownloaded = 'attachment_downloaded';
    case StoreWarrantyTermsChanged = 'store_warranty_terms_changed';
    case StoreAfterSalesToggled = 'store_after_sales_toggled';
    case StoreOrderLabelsChanged = 'store_order_labels_changed';
    case ExportGenerated = 'export_generated';
    case SecurityAlertRaised = 'security_alert_raised';
    case RetentionPurged = 'retention_purged';
    case UnlockSecretViewed = 'unlock_secret_viewed';
    case StoreProvisioned = 'store_provisioned';
    case StoreProvisionResent = 'store_provision_resent';
    case LoginActivated = 'login_activated';
    case StoreDeleted = 'store_deleted';
    case LoginEmailReleased = 'login_email_released';
    case PlatformRequestRejected = 'platform_request_rejected';
    case SupportSessionStarted = 'support_session_started';
    case SupportSessionEnded = 'support_session_ended';
    case SupportEntryRejected = 'support_entry_rejected';
    case SupportWriteRefused = 'support_write_refused';
}

<?php

namespace App\Domain\WhatsApp\Enums;

/** Estado da conexao da loja com a Meta (whatsapp_accounts.status). */
enum AccountStatus: string
{
    case Connecting = 'connecting';
    case Active = 'active';
    case ReconnectionRequired = 'reconnection_required';
    case Suspended = 'suspended';
}

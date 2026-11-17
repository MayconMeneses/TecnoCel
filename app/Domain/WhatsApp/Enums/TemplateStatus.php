<?php

namespace App\Domain\WhatsApp\Enums;

/** Estado do template na conta da loja; o envio exige Approved. */
enum TemplateStatus: string
{
    case Pending = 'PENDING';
    case Approved = 'APPROVED';
    case Rejected = 'REJECTED';
    case Paused = 'PAUSED';
}

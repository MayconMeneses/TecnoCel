<?php

namespace App\Domain\WhatsApp\Contracts;

use App\Domain\WhatsApp\Data\SendResult;
use App\Domain\WhatsApp\Data\TemplateMessage;
use App\Domain\WhatsApp\Models\WhatsAppAccount;

/** Envio de mensagem de template pela conta de uma loja. Nao lanca por falha de envio: devolve SendResult. */
interface WhatsAppGateway
{
    public function send(WhatsAppAccount $account, TemplateMessage $message): SendResult;
}

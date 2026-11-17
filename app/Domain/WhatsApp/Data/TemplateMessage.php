<?php

namespace App\Domain\WhatsApp\Data;

use InvalidArgumentException;

/** Mensagem de template a enviar. Telefone em E.164 (+5585...); sem token nem dado da loja. */
final readonly class TemplateMessage
{
    /** @param  list<string>  $bodyParameters  variaveis {{1}}, {{2}}... do corpo, na ordem */
    public function __construct(
        public string $toPhone,
        public string $templateName,
        public string $language,
        public array $bodyParameters = [],
    ) {
        if (preg_match('/^\+[0-9]{10,15}$/', $toPhone) !== 1) {
            throw new InvalidArgumentException('Telefone fora do formato E.164.');
        }
        if (preg_match('/^[a-z0-9_]+$/', $templateName) !== 1) {
            throw new InvalidArgumentException('Nome de template invalido.');
        }
    }
}

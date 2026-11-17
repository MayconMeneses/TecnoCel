<?php

namespace App\Domain\WhatsApp\Enums;

/** Categoria do template na Meta; define o preco e pode ser alterada por ela depois da aprovacao. */
enum TemplateCategory: string
{
    case Utility = 'UTILITY';
    case Marketing = 'MARKETING';
    case Authentication = 'AUTHENTICATION';
}

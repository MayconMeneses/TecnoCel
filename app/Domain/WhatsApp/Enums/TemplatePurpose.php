<?php

namespace App\Domain\WhatsApp\Enums;

/** Finalidade do template: uma das tres mensagens do produto por valor (REQ-032). */
enum TemplatePurpose: string
{
    case QuoteReady = 'quote_ready';
    case DeviceReady = 'device_ready';
    case AfterSales = 'after_sales';
}

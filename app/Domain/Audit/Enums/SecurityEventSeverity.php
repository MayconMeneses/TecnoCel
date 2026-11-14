<?php

namespace App\Domain\Audit\Enums;

enum SecurityEventSeverity: string
{
    case Info = 'info';
    case Warning = 'warning';
    case Critical = 'critical';
}

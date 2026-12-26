<?php

namespace App\Enums;

enum RiskStatus: string
{
    case Open = 'open';
    case Mitigated = 'mitigated';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::Mitigated => 'Mitigated',
            self::Closed => 'Closed',
        };
    }
}

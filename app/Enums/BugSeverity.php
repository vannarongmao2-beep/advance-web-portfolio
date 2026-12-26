<?php

namespace App\Enums;

enum BugSeverity: string
{
    case S1 = 's1';
    case S2 = 's2';
    case S3 = 's3';
    case S4 = 's4';

    public function label(): string
    {
        return match ($this) {
            self::S1 => 'S1 — Critical',
            self::S2 => 'S2 — High',
            self::S3 => 'S3 — Medium',
            self::S4 => 'S4 — Low',
        };
    }

    public function shortLabel(): string
    {
        return strtoupper($this->value);
    }
}

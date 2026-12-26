<?php

namespace App\Enums;

enum ProjectProfile: string
{
    case Lite = 'lite';
    case Standard = 'standard';
    case Formal = 'formal';

    public function label(): string
    {
        return match ($this) {
            self::Lite => 'Lite',
            self::Standard => 'Standard',
            self::Formal => 'Formal',
        };
    }

    public function showsSprints(): bool
    {
        return $this !== self::Lite;
    }
}

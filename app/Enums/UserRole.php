<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case PM = 'pm';
    case PO = 'po';
    case Developer = 'developer';
    case QA = 'qa';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::PM => 'Project Manager',
            self::PO => 'Product Owner',
            self::Developer => 'Developer',
            self::QA => 'QA Engineer',
        };
    }

    public function canManageProjects(): bool
    {
        return in_array($this, [self::Admin, self::PM], true);
    }

    public function seesAllProjects(): bool
    {
        return in_array($this, [self::Admin, self::PM, self::PO], true);
    }
}

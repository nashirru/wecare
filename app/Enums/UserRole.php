<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Redaktur = 'redaktur';
    case Penulis = 'penulis';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Redaktur => 'Redaktur',
            self::Penulis => 'Penulis',
        };
    }

    public function isEditorialStaff(): bool
    {
        return $this === self::Admin || $this === self::Redaktur;
    }

    public function requiresTwoFactor(): bool
    {
        return $this->isEditorialStaff();
    }
}

<?php

namespace App\Enums;

enum RoleName: string
{
    case Admin = 'admin';
    case User = 'user';

    public function displayName(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::User => 'Pengguna',
        };
    }
}

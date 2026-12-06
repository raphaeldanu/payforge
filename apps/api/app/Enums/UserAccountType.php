<?php

namespace App\Enums;

enum UserAccountType: string
{
    case ADMIN = 'admin';
    case MERCHANT = 'merchant';

    public function label(): string
    {
        return match ($this) {
            self::ADMIN => 'Admin',
            self::MERCHANT => 'Merchant'
        };
    }
}

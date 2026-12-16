<?php

namespace App\Enums;

enum ApiCredentialStatus: string
{
    case ACTIVE = 'active';
    case REVOKED = 'revoked';
    case EXPIRED = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::ACTIVE => 'Active',
            self::REVOKED => 'Revoked',
            self::EXPIRED => 'Expired',
        };
    }
}

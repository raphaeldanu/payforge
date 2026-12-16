<?php

namespace App\Enums;

enum ApiCredentialEnvironment: string
{
    case LIVE = 'live';
    case TEST = 'test';

    public function label(): string
    {
        return match ($this) {
            self::LIVE => 'Live',
            self::TEST => 'Test',
        };
    }
}

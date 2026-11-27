<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Owner = 'owner';
    case Agent = 'agent';
    case Buyer = 'buyer';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /** Roles that may post properties. */
    public static function advertisers(): array
    {
        return [self::Owner->value, self::Agent->value, self::Admin->value];
    }
}

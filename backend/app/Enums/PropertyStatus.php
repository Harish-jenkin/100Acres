<?php

namespace App\Enums;

enum PropertyStatus: string
{
    case Draft = 'draft';
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case ChangesRequested = 'changes_requested';
    case Sold = 'sold';
    case Rented = 'rented';
    case Inactive = 'inactive';

    /** Statuses visible to the public. */
    public static function public(): array
    {
        return [self::Approved->value];
    }
}

<?php

namespace App\Enums;

enum OwnershipType: string
{
    case Freehold = 'freehold';
    case Leasehold = 'leasehold';
    case CoopSociety = 'cooperative_society';
    case PowerOfAttorney = 'power_of_attorney';
}

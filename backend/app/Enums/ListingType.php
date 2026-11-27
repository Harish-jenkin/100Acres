<?php

namespace App\Enums;

/** Search intent (derived from transaction type + category group). */
enum ListingType: string
{
    case Buy = 'buy';
    case Rent = 'rent';
    case Pg = 'pg';
    case Commercial = 'commercial';
}

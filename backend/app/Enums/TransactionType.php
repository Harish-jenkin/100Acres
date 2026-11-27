<?php

namespace App\Enums;

enum TransactionType: string
{
    case Sell = 'sell';
    case Rent = 'rent';
    case Pg = 'pg';
}

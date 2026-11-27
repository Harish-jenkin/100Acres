<?php

namespace App\Enums;

enum AgeBand: string
{
    case New = 'new';
    case ZeroToOne = '0_1';
    case OneToFive = '1_5';
    case FiveToTen = '5_10';
    case OverTen = '10_plus';
}

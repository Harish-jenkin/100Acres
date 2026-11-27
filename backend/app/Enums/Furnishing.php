<?php

namespace App\Enums;

enum Furnishing: string
{
    case Unfurnished = 'unfurnished';
    case SemiFurnished = 'semi_furnished';
    case FullyFurnished = 'fully_furnished';
}

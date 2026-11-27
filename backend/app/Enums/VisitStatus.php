<?php

namespace App\Enums;

enum VisitStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Rescheduled = 'rescheduled';
    case Declined = 'declined';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
}

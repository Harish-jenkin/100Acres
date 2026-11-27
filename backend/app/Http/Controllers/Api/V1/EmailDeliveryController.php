<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\EmailDelivery;

class EmailDeliveryController extends Controller
{
    public function show(EmailDelivery $emailDelivery)
    {
        return $this->ok([
            'status' => $emailDelivery->status,
            'sent_at' => $emailDelivery->sent_at,
            'message' => $emailDelivery->status === 'failed'
                ? 'The email could not be sent. Please try again.'
                : null,
        ]);
    }
}

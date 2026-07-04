<?php

namespace App\Enums;

enum PaymentState: string
{
    case Created = 'created';
    case Initiated = 'initiated';
    case Processing = 'processing';
    case Verifying = 'verifying';
    case Paid = 'paid';
    case Failed = 'failed';
    case Expired = 'expired';
    case ManualReview = 'manual_review';
}

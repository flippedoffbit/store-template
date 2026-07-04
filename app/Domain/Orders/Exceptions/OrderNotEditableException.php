<?php

namespace App\Domain\Orders\Exceptions;

use App\Models\Order;
use RuntimeException;

class OrderNotEditableException extends RuntimeException
{
    public static function forOrder(Order $order): self
    {
        return new self("Order #{$order->id} ({$order->number}) is no longer editable.");
    }
}

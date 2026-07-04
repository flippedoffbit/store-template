<?php

namespace App\Domain\Subscriptions\Exceptions;

use RuntimeException;

class SubscriptionsDisabledException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Subscriptions are not enabled.');
    }
}

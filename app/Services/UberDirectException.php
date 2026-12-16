<?php

namespace App\Services;

/** An Uber Direct failure whose message is safe to show a customer or staff. */
class UberDirectException extends \RuntimeException
{
    public function __construct(string $message, public readonly string $uberCode = '')
    {
        parent::__construct($message);
    }
}

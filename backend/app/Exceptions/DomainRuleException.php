<?php

namespace App\Exceptions;

use Exception;

class DomainRuleException extends Exception
{
    public function __construct(
        string $message,
        public readonly int $httpStatus = 422,
        public readonly array $errors = []
    ) {
        parent::__construct($message);
    }
}

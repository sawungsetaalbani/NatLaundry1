<?php

namespace App\Exceptions;

use RuntimeException;

/** Dilempar ApiClient saat backend membalas error (atau tidak bisa dihubungi). */
class ApiRequestException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $status = 500,
        public readonly array $errors = [],
    ) {
        parent::__construct($message);
    }

    /** Bentuk yang siap dipakai withErrors(). */
    public function toErrors(): array
    {
        return $this->errors ?: ['api' => [$this->getMessage()]];
    }
}

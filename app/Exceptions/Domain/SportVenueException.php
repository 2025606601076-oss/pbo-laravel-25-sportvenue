<?php

declare(strict_types=1);

namespace App\Exceptions\Domain;

use Exception;
use Throwable;

/**
 * Base exception carrying a stable domain code and diagnostic context.
 */
class SportVenueException extends Exception
{
    /**
     * @param  array<string, mixed>  $context
     */
    public function __construct(
        string $message,
        private string $errorCode = 'SPORT_VENUE_ERROR',
        private array $context = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }

    /**
     * @return array<string, mixed>
     */
    public function getContext(): array
    {
        return $this->context;
    }
}

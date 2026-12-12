<?php

declare(strict_types=1);

namespace App\Exception;

/**
 * Base class of the business rule violations.
 *
 * Messages are written for API clients and are safe to expose. The HTTP
 * status is declared on each subclass with #[WithHttpStatus], so the domain
 * code never builds HTTP responses itself (see ApiExceptionSubscriber).
 */
abstract class DomainException extends \RuntimeException
{
    /** Stable, machine-readable error code that clients can rely on (e.g. for translations). */
    abstract public function errorCode(): string;
}

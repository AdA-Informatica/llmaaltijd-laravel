<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;
use Throwable;

/**
 * Thrown when the Python nutrition service cannot be reached or answers with
 * an error, so callers can show a friendly message instead of a crash.
 */
final class PythonServiceException extends RuntimeException
{
    /**
     * @param  Throwable  $previous  Connection failure raised by the HTTP client.
     */
    public static function unreachable(Throwable $previous): self
    {
        return new self('The Python nutrition service is unreachable.', 0, $previous);
    }

    /**
     * @param  int  $status  HTTP status returned by the Python service.
     */
    public static function failedResponse(int $status): self
    {
        return new self("The Python nutrition service responded with HTTP {$status}.");
    }
}

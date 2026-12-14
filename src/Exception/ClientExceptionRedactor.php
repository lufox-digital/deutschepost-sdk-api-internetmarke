<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace DeutschePost\Sdk\Internetmarke\Exception;

use Http\Client\Exception as HttpClientException;
use Http\Client\Exception\TransferException;
use Psr\Http\Client\NetworkExceptionInterface;
use Psr\Http\Client\RequestExceptionInterface;

/**
 * Removes the access token and the credentials from the requests held in an exception chain.
 *
 * @internal
 */
class ClientExceptionRedactor
{
    /**
     * Returns the exception chain without the access token and credentials.
     *
     * PSR-18 client exceptions hold the request, with Authorization header and credentials.
     * Each of them is replaced by a copy without them. The links above
     * such a copy are replaced by plain copies, because an exception's
     * previous cannot be reassigned. A chain without client exceptions is
     * returned unchanged.
     */
    public static function redact(\Throwable $exception): \Throwable
    {
        $previous = $exception->getPrevious();
        $redactedPrevious = $previous instanceof \Throwable ? self::redact($previous) : null;

        if ($exception instanceof NetworkExceptionInterface) {
            return new RedactedNetworkException(
                $exception->getMessage(),
                $exception->getCode(),
                $exception->getRequest(),
                $redactedPrevious,
            );
        }

        if ($exception instanceof RequestExceptionInterface) {
            return new RedactedRequestException(
                $exception->getMessage(),
                $exception->getCode(),
                $exception->getRequest(),
                $redactedPrevious,
            );
        }

        if ($redactedPrevious === $previous) {
            return $exception;
        }

        // PluginClient passes only HTTPlug exceptions through its plugins
        return $exception instanceof HttpClientException
            ? new TransferException($exception->getMessage(), $exception->getCode(), $redactedPrevious)
            : new \RuntimeException($exception->getMessage(), $exception->getCode(), $redactedPrevious);
    }
}

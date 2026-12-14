<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace DeutschePost\Sdk\Internetmarke\Exception;

/**
 * Wraps arbitrary throwables into SDK exceptions.
 *
 * @internal
 */
class ServiceExceptionFactory
{
    /**
     * Idempotent exception converter for service catch-all blocks.
     *
     * Returns ServiceException instances unchanged (including subtypes
     * like AuthenticationErrorHttpException). Wraps everything else
     * in a generic ServiceException, with the access token and credentials removed
     * from the wrapped exception chain.
     */
    public static function create(\Throwable $exception): ServiceException
    {
        return $exception instanceof ServiceException
            ? $exception
            : new ServiceException($exception->getMessage(), $exception->getCode(), ClientExceptionRedactor::redact($exception));
    }

    /**
     * Always wraps in a new ServiceException, even if already a ServiceException subtype.
     *
     * Unlike create(), which returns ServiceException instances unchanged,
     * this method always creates a fresh wrapping ServiceException. The
     * access token and credentials are removed from the wrapped exception chain.
     */
    public static function wrapInServiceException(\Throwable $exception): ServiceException
    {
        return new ServiceException($exception->getMessage(), $exception->getCode(), ClientExceptionRedactor::redact($exception));
    }
}

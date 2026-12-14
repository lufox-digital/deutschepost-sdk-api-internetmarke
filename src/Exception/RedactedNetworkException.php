<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace DeutschePost\Sdk\Internetmarke\Exception;

use DeutschePost\Sdk\Internetmarke\Http\RequestRedactor;
use Http\Client\Exception as HttpClientException;
use Psr\Http\Client\NetworkExceptionInterface;
use Psr\Http\Message\RequestInterface;

/**
 * Copy of a PSR-18 network exception whose request no longer carries the access token
 * or the OAuth credentials.
 *
 * ServiceExceptionFactory puts it in place of the HTTP client's exception
 * in the getPrevious() chain of a ServiceException.
 *
 * @internal
 */
class RedactedNetworkException extends \RuntimeException implements NetworkExceptionInterface, HttpClientException
{
    private readonly RequestInterface $request;

    public function __construct(string $message, int $code, RequestInterface $request, ?\Throwable $previous = null)
    {
        $this->request = RequestRedactor::redact($request);
        parent::__construct($message, $code, $previous);
    }

    public function getRequest(): RequestInterface
    {
        return $this->request;
    }
}

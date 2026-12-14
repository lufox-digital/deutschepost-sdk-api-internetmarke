<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace DeutschePost\Sdk\Internetmarke\Http\ClientPlugin;

use DeutschePost\Sdk\Internetmarke\Exception\ClientExceptionRedactor;
use Http\Client\Common\Plugin;
use Http\Client\Exception as HttpClientException;
use Http\Promise\Promise;
use Psr\Http\Message\RequestInterface;

/**
 * Removes the access token and credentials from the HTTP client's exceptions before the
 * outer plugins (logger included) and the caller see them.
 *
 * Belongs last in the plugin list, next to the HTTP client.
 *
 * @internal
 */
final class ClientExceptionRedactionPlugin implements Plugin
{
    /**
     * @param callable(RequestInterface): Promise $next
     * @param callable(RequestInterface): Promise $first
     */
    public function handleRequest(RequestInterface $request, callable $next, callable $first): Promise
    {
        return $next($request)->then(
            null,
            static function (HttpClientException $exception): never {
                throw ClientExceptionRedactor::redact($exception);
            }
        );
    }
}

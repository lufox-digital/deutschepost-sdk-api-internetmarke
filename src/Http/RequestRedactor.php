<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace DeutschePost\Sdk\Internetmarke\Http;

use Http\Discovery\Psr17FactoryDiscovery;
use Psr\Http\Message\RequestInterface;

/**
 * Removes the access token and the OAuth credentials from a request.
 *
 * @internal
 */
final class RequestRedactor
{
    private const string REDACTED = '[REDACTED]';

    /**
     * Form-encoded body parameter names that carry secrets.
     */
    private const array SENSITIVE_FORM_PARAMS = [
        'client_secret',
        'password',
    ];

    /**
     * Returns a copy without the Authorization header and with the secret
     * form parameters of the body redacted.
     */
    public static function redact(RequestInterface $request): RequestInterface
    {
        $request = $request->withoutHeader('Authorization');

        if (!str_contains($request->getHeaderLine('Content-Type'), 'application/x-www-form-urlencoded')) {
            return $request;
        }

        $stream = $request->getBody();
        if (!$stream->isSeekable()) {
            return $request;
        }

        $body = (string) $stream;
        $stream->rewind();
        $redactedBody = self::redactFormParams($body);
        if ($redactedBody === $body) {
            return $request;
        }

        return $request->withBody(Psr17FactoryDiscovery::findStreamFactory()->createStream($redactedBody));
    }

    public static function redactFormParams(string $body): string
    {
        foreach (self::SENSITIVE_FORM_PARAMS as $param) {
            $body = preg_replace(
                '/((?:^|&)' . preg_quote($param, '/') . '=)[^&]*/i',
                '$1' . self::REDACTED,
                $body,
            ) ?? $body;
        }

        return $body;
    }
}

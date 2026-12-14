<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace DeutschePost\Sdk\Internetmarke\Test\TestCase;

use Psr\Http\Message\MessageInterface;

/**
 * Walks an exception and its getPrevious() chain and asserts that no link
 * exposes a secret: not in its message, its stringified trace, or any header
 * or body of a request or response it holds. Raw trace arguments are out of scope:
 * they depend on zend.exception_ignore_args.
 */
trait ExceptionChainAssertions
{
    private static function assertExceptionChainDoesNotExpose(string $secret, \Throwable $exception): void
    {
        // the stringified trace abbreviates string arguments to 15 characters
        $prefix = substr($secret, 0, 13);

        for ($e = $exception; $e instanceof \Throwable; $e = $e->getPrevious()) {
            self::assertStringNotContainsString($prefix, $e->getMessage(), $e::class . ' message');
            self::assertStringNotContainsString($prefix, $e->getTraceAsString(), $e::class . ' trace');

            foreach (['getRequest', 'getResponse'] as $getter) {
                $message = method_exists($e, $getter) ? $e->$getter() : null;
                if (!$message instanceof MessageInterface) {
                    continue;
                }

                $body = $message->getBody();
                $content = (string) $body;
                if ($body->isSeekable()) {
                    $body->rewind();
                }

                self::assertStringNotContainsString($prefix, $content, sprintf('%s::%s() body', $e::class, $getter));

                foreach ($message->getHeaders() as $name => $values) {
                    foreach ($values as $value) {
                        self::assertStringNotContainsString(
                            $prefix,
                            $value,
                            sprintf('%s::%s() header %s', $e::class, $getter, $name),
                        );
                    }
                }
            }
        }
    }
}

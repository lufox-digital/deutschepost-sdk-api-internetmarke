<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace DeutschePost\Sdk\Internetmarke\Test\Exception;

use DeutschePost\Sdk\Internetmarke\Exception\AuthenticationException;
use DeutschePost\Sdk\Internetmarke\Exception\ServiceException;
use DeutschePost\Sdk\Internetmarke\Exception\ServiceExceptionFactory;
use DeutschePost\Sdk\Internetmarke\Test\TestCase\ExceptionChainAssertions;
use Http\Client\Exception\NetworkException;
use Http\Client\Exception\RequestException;
use Nyholm\Psr7\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\NetworkExceptionInterface;
use Psr\Http\Client\RequestExceptionInterface;
use Psr\Http\Message\RequestInterface;

class ServiceExceptionFactoryTest extends TestCase
{
    use ExceptionChainAssertions;

    private const string TOKEN = 'dummy-access-token-0815';

    #[Test]
    public function createPassesThroughServiceException(): void
    {
        $original = new ServiceException('Already an SDK exception', 42);
        $result = ServiceExceptionFactory::create($original);

        self::assertSame($original, $result);
    }

    #[Test]
    public function createPassesThroughServiceExceptionSubtype(): void
    {
        $original = new AuthenticationException('Auth failed', 401);
        $result = ServiceExceptionFactory::create($original);

        self::assertSame($original, $result);
        self::assertInstanceOf(AuthenticationException::class, $result);
    }

    #[Test]
    public function createWrapsGenericThrowable(): void
    {
        $previous = new \RuntimeException('Connection refused', 99);
        $result = ServiceExceptionFactory::create($previous);

        self::assertInstanceOf(ServiceException::class, $result);
        self::assertSame('Connection refused', $result->getMessage());
        self::assertSame(99, $result->getCode());
        self::assertSame($previous, $result->getPrevious());
    }

    #[Test]
    public function wrapInServiceExceptionWrapsThrowable(): void
    {
        $previous = new \RuntimeException('Something went wrong', 99);
        $exception = ServiceExceptionFactory::wrapInServiceException($previous);

        self::assertInstanceOf(ServiceException::class, $exception);
        self::assertSame('Something went wrong', $exception->getMessage());
        self::assertSame(99, $exception->getCode());
        self::assertSame($previous, $exception->getPrevious());
    }

    private static function requestWithToken(): RequestInterface
    {
        return new Request('GET', 'https://api.example.com/v1/app/profile', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . self::TOKEN,
        ]);
    }

    /**
     * A client exception that is neither an HTTPlug class nor mutable.
     */
    private static function readonlyRequestException(string $message, ?\Throwable $previous = null): RequestExceptionInterface
    {
        return new class ($message, self::requestWithToken(), $previous) extends \RuntimeException implements RequestExceptionInterface {
            public function __construct(string $message, private readonly RequestInterface $request, ?\Throwable $previous)
            {
                parent::__construct($message, 7, $previous);
            }

            public function getRequest(): RequestInterface
            {
                return $this->request;
            }
        };
    }

    /**
     * @return array<string, array{\Throwable}>
     */
    public static function clientExceptionChainProvider(): array
    {
        return [
            'HTTPlug network exception' => [
                new NetworkException('Connection refused', self::requestWithToken()),
            ],
            'custom request exception with readonly request' => [
                self::readonlyRequestException('Bad request target'),
            ],
            'network exception wrapping a request exception' => [
                new NetworkException(
                    'Connection refused',
                    self::requestWithToken(),
                    new RequestException('cURL error 7', self::requestWithToken()),
                ),
            ],
            'plain exception wrapping a request exception' => [
                new \RuntimeException('Transfer failed', 5, self::readonlyRequestException('Bad request target')),
            ],
        ];
    }

    #[Test]
    #[DataProvider('clientExceptionChainProvider')]
    public function createRemovesTokenFromClientExceptionChain(\Throwable $exception): void
    {
        $result = ServiceExceptionFactory::create($exception);

        self::assertSame($exception->getMessage(), $result->getMessage());
        self::assertSame($exception->getCode(), $result->getCode());
        self::assertExceptionChainDoesNotExpose(self::TOKEN, $result);

        // the chain keeps its shape: same length, messages, codes and PSR-18 types
        $original = $exception;
        $copy = $result->getPrevious();
        while ($original instanceof \Throwable) {
            self::assertInstanceOf(\Throwable::class, $copy);
            self::assertSame($original->getMessage(), $copy->getMessage());
            self::assertSame($original->getCode(), $copy->getCode());
            self::assertSame($original instanceof NetworkExceptionInterface, $copy instanceof NetworkExceptionInterface);
            self::assertSame($original instanceof RequestExceptionInterface, $copy instanceof RequestExceptionInterface);
            if ($original instanceof RequestExceptionInterface && $copy instanceof RequestExceptionInterface) {
                self::assertSame((string) $original->getRequest()->getUri(), (string) $copy->getRequest()->getUri());
                self::assertSame('application/json', $copy->getRequest()->getHeaderLine('Accept'));
            }

            $original = $original->getPrevious();
            $copy = $copy->getPrevious();
        }

        self::assertNull($copy);
    }

    #[Test]
    public function wrapInServiceExceptionRemovesTokenFromClientExceptionChain(): void
    {
        $exception = new NetworkException('Connection refused', self::requestWithToken());

        $result = ServiceExceptionFactory::wrapInServiceException($exception);

        self::assertSame('Connection refused', $result->getMessage());
        self::assertInstanceOf(NetworkExceptionInterface::class, $result->getPrevious());
        self::assertExceptionChainDoesNotExpose(self::TOKEN, $result);
    }
}

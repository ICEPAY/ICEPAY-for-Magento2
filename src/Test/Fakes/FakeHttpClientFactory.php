<?php

declare(strict_types=1);

namespace Icepay\Payment\Test\Fakes;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Icepay\Payment\Gateway\HttpClientFactoryInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;

final class FakeHttpClientFactory implements HttpClientFactoryInterface
{
    private const HTTP_OK = 200;

    private array $requestHistory = [];
    private readonly HandlerStack $stack;

    private function __construct(MockHandler $handler)
    {
        $this->stack = HandlerStack::create($handler);
        $this->stack->push(Middleware::history($this->requestHistory));
    }

    public static function returning(string ...$responseBodies): self
    {
        return new self(new MockHandler(array_map(
            static fn (string $responseBody): Response => new Response(self::HTTP_OK, [], $responseBody),
            $responseBodies
        )));
    }

    public static function respondingWithStatus(int $statusCode, string $responseBody): self
    {
        return new self(new MockHandler([new Response($statusCode, [], $responseBody)]));
    }

    public static function unreachable(): self
    {
        return new self(new MockHandler([
            new ConnectException('Connection refused', new Request('GET', 'payments/methods')),
        ]));
    }

    public static function failingWith(\Throwable $failure): self
    {
        return new self(new MockHandler([$failure]));
    }

    public static function unused(): self
    {
        return new self(new MockHandler([]));
    }

    public function create(array $config): ClientInterface
    {
        return new Client(['handler' => $this->stack] + $config);
    }

    public function requestCount(): int
    {
        return count($this->requestHistory);
    }

    public function lastRequest(): RequestInterface
    {
        return $this->lastHistoryEntry()['request'];
    }

    public function lastRequestOptions(): array
    {
        return $this->lastHistoryEntry()['options'];
    }

    public function lastRequestBody(): array
    {
        return json_decode((string) $this->lastRequest()->getBody(), true, 512, JSON_THROW_ON_ERROR);
    }

    private function lastHistoryEntry(): array
    {
        if ($this->requestHistory === []) {
            throw new \LogicException('No request was sent through the fake HTTP client');
        }

        return $this->requestHistory[array_key_last($this->requestHistory)];
    }
}

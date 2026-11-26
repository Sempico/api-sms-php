<?php

declare(strict_types=1);

namespace Sempico\Api\Http;

use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Sempico\Api\Exception\TransportException;

/**
 * Transport for any PSR-18 HTTP client: Guzzle, Symfony HttpClient, Buzz and others.
 *
 * Example with Guzzle:
 *     new Psr18Transport(new \GuzzleHttp\Client(['timeout' => 30]), new \GuzzleHttp\Psr7\HttpFactory());
 */
final class Psr18Transport implements TransportInterface
{
    public function __construct(
        private readonly ClientInterface $client,
        private readonly RequestFactoryInterface $requestFactory,
    ) {}

    public function get(string $url, array $headers = []): Response
    {
        $request = $this->requestFactory->createRequest('GET', $url);
        foreach ($headers as $name => $value) {
            $request = $request->withHeader($name, $value);
        }

        try {
            $response = $this->client->sendRequest($request);
        } catch (ClientExceptionInterface $e) {
            // The URL holds the token, and many clients put the URL into the message.
            // The original exception is not chained, so the token never reaches the logs.
            throw new TransportException(sprintf(
                'Request to Sempico API failed: %s: %s',
                $e::class,
                self::redact($e->getMessage(), $url),
            ));
        }

        return new Response($response->getStatusCode(), (string) $response->getBody());
    }

    private static function redact(string $message, string $url): string
    {
        $query = parse_url($url, PHP_URL_QUERY);
        if (!\is_string($query) || $query === '') {
            return $message;
        }

        parse_str($query, $params);
        $token = $params['token'] ?? null;
        if (!\is_string($token) || $token === '') {
            return $message;
        }

        return str_replace([$token, rawurlencode($token), urlencode($token)], '***', $message);
    }
}

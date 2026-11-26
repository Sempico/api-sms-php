<?php

declare(strict_types=1);

namespace Sempico\Api;

use Sempico\Api\Exception\ApiException;
use Sempico\Api\Exception\UnexpectedResponseException;
use Sempico\Api\Http\CurlTransport;
use Sempico\Api\Http\Response;
use Sempico\Api\Http\TransportInterface;
use Sempico\Api\Sms\SmsService;

/**
 * Entry point of the SDK.
 *
 *     $sempico = new SempicoClient('YOUR_TOKEN');
 *     $result = $sempico->sms()->sendText('380501234567', 'SMS', 'Hello!');
 */
final class SempicoClient
{
    private readonly Config $config;
    private readonly TransportInterface $transport;
    private ?SmsService $sms = null;

    public function __construct(
        #[\SensitiveParameter]
        string|Config $config,
        ?TransportInterface $transport = null,
    ) {
        $this->config = \is_string($config) ? new Config($config) : $config;
        $this->transport = $transport ?? new CurlTransport($this->config->timeout, $this->config->connectTimeout);
    }

    public function sms(): SmsService
    {
        return $this->sms ??= new SmsService($this);
    }

    public function config(): Config
    {
        return $this->config;
    }

    /**
     * Sends a GET request with the token. Low level: use sms() instead.
     *
     * @internal
     *
     * @param array<string, mixed> $query
     */
    public function get(string $path, array $query): Response
    {
        $query = ['token' => $this->config->token] + $query;
        $url = $this->config->baseUri . ltrim($path, '/') . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);

        return $this->transport->get($url, [
            'Accept' => 'application/json',
            'User-Agent' => Version::userAgent(),
        ]);
    }

    /**
     * @internal
     */
    public function decode(Response $response): mixed
    {
        try {
            return json_decode($response->body, true, 512, JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING);
        } catch (\JsonException) {
            return null;
        }
    }

    /**
     * Decodes a successful response or throws the exception for the API error.
     *
     * @internal
     *
     * @return array<array-key, mixed>
     */
    public function decodeOrThrow(Response $response): array
    {
        $data = $this->decode($response);

        if (\is_array($data) && isset($data['error']) && \is_string($data['error'])) {
            throw ApiException::create($data['error'], $response->status, $response->body);
        }

        if ($response->status < 200 || $response->status >= 300) {
            throw ApiException::create('http_' . $response->status, $response->status, $response->body);
        }

        if (!\is_array($data)) {
            throw new UnexpectedResponseException('unexpected_response', $response->status, $response->body, 'Sempico API returned a response that is not JSON.');
        }

        return $data;
    }
}

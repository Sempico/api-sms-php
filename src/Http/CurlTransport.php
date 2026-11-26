<?php

declare(strict_types=1);

namespace Sempico\Api\Http;

use Sempico\Api\Exception\TransportException;

/**
 * Default transport based on ext-curl. TLS verification is always on.
 */
final class CurlTransport implements TransportInterface
{
    public function __construct(
        private readonly float $timeout = 30.0,
        private readonly float $connectTimeout = 10.0,
    ) {
        if (!\function_exists('curl_init')) {
            throw new \LogicException('ext-curl is required for CurlTransport. Install it or pass a Psr18Transport.');
        }
    }

    public function get(string $url, array $headers = []): Response
    {
        if ($url === '') {
            throw new \InvalidArgumentException('URL must not be empty.');
        }

        $ch = curl_init();

        $headerLines = [];
        foreach ($headers as $name => $value) {
            $headerLines[] = $name . ': ' . $value;
        }

        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_HTTPGET => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_TIMEOUT_MS => (int) ($this->timeout * 1000),
            CURLOPT_CONNECTTIMEOUT_MS => (int) ($this->connectTimeout * 1000),
            CURLOPT_HTTPHEADER => $headerLines,
        ]);

        $body = curl_exec($ch);

        if (!\is_string($body)) {
            throw new TransportException(sprintf('Request to Sempico API failed: %s (cURL error %d).', curl_error($ch), curl_errno($ch)));
        }

        return new Response((int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE), $body);
    }
}

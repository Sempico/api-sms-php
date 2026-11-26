<?php

declare(strict_types=1);

namespace Sempico\Api\Http;

use Sempico\Api\Exception\TransportException;

/**
 * Sends HTTP requests to the API. Implement it to use your own HTTP client.
 */
interface TransportInterface
{
    /**
     * @param array<string, string> $headers
     *
     * @throws TransportException when the request could not be sent or no response was received
     */
    public function get(string $url, array $headers = []): Response;
}

<?php

declare(strict_types=1);

namespace Sempico\Api\Http;

/**
 * Raw HTTP response from the API.
 */
final class Response
{
    public function __construct(
        public readonly int $status,
        public readonly string $body,
    ) {}
}

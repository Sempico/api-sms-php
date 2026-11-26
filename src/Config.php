<?php

declare(strict_types=1);

namespace Sempico\Api;

/**
 * Settings of the API client.
 */
final class Config
{
    public const DEFAULT_BASE_URI = 'https://api.sempico.solutions/';

    public readonly string $baseUri;

    /**
     * @param string $token           Token created in the Sempico Web app
     * @param string $baseUri         API base URL
     * @param float  $timeout         Total time of a request, seconds
     * @param float  $connectTimeout  Time to connect to the API, seconds
     */
    public function __construct(
        #[\SensitiveParameter]
        public readonly string $token,
        string $baseUri = self::DEFAULT_BASE_URI,
        public readonly float $timeout = 30.0,
        public readonly float $connectTimeout = 10.0,
    ) {
        if (trim($token) === '') {
            throw new \InvalidArgumentException('Sempico API token must not be empty.');
        }
        if (!str_starts_with($baseUri, 'https://') && !str_starts_with($baseUri, 'http://')) {
            throw new \InvalidArgumentException('Sempico API base URI must start with https://.');
        }

        $this->baseUri = rtrim($baseUri, '/') . '/';
    }

    /**
     * Keeps the token out of var_dump() and logs.
     *
     * @return array<string, mixed>
     */
    public function __debugInfo(): array
    {
        return [
            'token' => '***',
            'baseUri' => $this->baseUri,
            'timeout' => $this->timeout,
            'connectTimeout' => $this->connectTimeout,
        ];
    }
}

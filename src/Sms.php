<?php

declare(strict_types=1);

namespace Sempico\Api;

/**
 * @deprecated since 2.0, will be removed in 3.0. Use \Sempico\Api\SempicoClient, see UPGRADE.md.
 */
class Sms
{
    /**
     * Send SMS, HLR or MNP request
     * @param array<string, mixed> $config Parameters of the /send method
     * @return array{result: string|bool, http_code: int, request_error: string}
     */
    public static function send(array $config)
    {
        $route = 'send?' . http_build_query($config);

        $client = new ApiClient();

        return $client->curlRequest($route, false, []);
    }

    /**
     * Check replacement rules of SMS data (/replacement)
     * @param array<string, mixed> $config Parameters of the /replacement method
     * @return array{result: string|bool, http_code: int, request_error: string}
     */
    public static function replacement(array $config)
    {
        $route = 'replacement?' . http_build_query($config);

        $client = new ApiClient();

        return $client->curlRequest($route, false, []);
    }

    /**
     * @deprecated Use Sms::replacement()
     * @param array<string, mixed> $config
     * @return array{result: string|bool, http_code: int, request_error: string}
     */
    public static function refactore(array $config)
    {
        return self::replacement($config);
    }
}

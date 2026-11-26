<?php

declare(strict_types=1);

namespace Sempico\Api;

/**
 * @deprecated since 2.0, will be removed in 3.0. Use \Sempico\Api\SempicoClient, see UPGRADE.md.
 */
class ApiClient
{
    /**
     * API base URL
     * @var non-empty-string
     */
    private string $domain = 'https://api.sempico.solutions/';

    /**
     * Make a GET request to the API
     * @param string $url Route with query string, relative to the base URL
     * @param string|bool $customMethod Deprecated, kept for backward compatibility
     * @param array<array-key, mixed> $data Deprecated, kept for backward compatibility
     * @return array{result: string|bool, http_code: int, request_error: string}
     */
    public function curlRequest(string $url, string|bool $customMethod, array $data): mixed
    {
        $output = [];
        $ch = curl_init();

        curl_setopt($ch, CURLOPT_URL, $this->domain . $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_USERAGENT, 'sempico-php/' . Version::SDK . ' (PHP ' . PHP_VERSION . ')');

        if (is_string($customMethod) && $customMethod !== '') {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data, JSON_THROW_ON_ERROR));
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $customMethod);
        }

        $output['result'] = curl_exec($ch);
        $output['http_code'] = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $output['request_error'] = curl_error($ch);

        return $output;
    }
}

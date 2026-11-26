<?php

namespace Sempico\Api;

class Sms
{
    /**
     * Send SMS, HLR or MNP request
     * @param array $config Parameters of the /send method
     * @return array
     */
    public static function send(array $config)
    {
        $route = 'send?' . http_build_query($config);

        $client = new ApiClient();

        return $client->curlRequest($route, false, []);
    }

    /**
     * Check replacement rules of SMS data (/replacement)
     * @param array $config Parameters of the /replacement method
     * @return array
     */
    public static function replacement(array $config)
    {
        $route = 'replacement?' . http_build_query($config);

        $client = new ApiClient();

        return $client->curlRequest($route, false, []);
    }

    /**
     * @deprecated Use Sms::replacement()
     * @param array $config
     * @return array
     */
    public static function refactore(array $config)
    {
        return self::replacement($config);
    }
}

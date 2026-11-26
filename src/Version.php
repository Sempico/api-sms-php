<?php

declare(strict_types=1);

namespace Sempico\Api;

final class Version
{
    public const SDK = '2.0.0';

    public static function userAgent(): string
    {
        return 'sempico-php/' . self::SDK . ' (PHP ' . PHP_VERSION . ')';
    }
}

<?php

declare(strict_types=1);

namespace Sempico\Api\Laravel\Facades;

use Illuminate\Support\Facades\Facade;
use Sempico\Api\SempicoClient;

/**
 * @method static \Sempico\Api\Sms\SmsService sms()
 * @method static \Sempico\Api\Config config()
 *
 * @see SempicoClient
 */
final class Sempico extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return SempicoClient::class;
    }
}

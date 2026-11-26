<?php

declare(strict_types=1);

namespace Sempico\Api\Enum;

/**
 * Value of the `state` parameter of a delivery report.
 */
enum DeliveryState: string
{
    case Delivered = 'DELIVRD';
    case Undelivered = 'UNDELIV';
    case Expired = 'EXPIRED';
    case Enroute = 'ENROUTE';

    /**
     * True when the state will not change any more.
     */
    public function isFinal(): bool
    {
        return $this !== self::Enroute;
    }
}

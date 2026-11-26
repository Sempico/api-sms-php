<?php

declare(strict_types=1);

namespace Sempico\Api\Enum;

/**
 * Value of the `type` parameter of /send.
 */
enum MessageType: string
{
    case Sms = 'sms';
    case FlashSms = 'flashsms';
    case WapPush = 'wappush';
    case VCard = 'vcard';
    case Hlr = 'hlr';
    case Mnp = 'mnp';
}

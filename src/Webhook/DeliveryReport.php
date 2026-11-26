<?php

declare(strict_types=1);

namespace Sempico\Api\Webhook;

use Sempico\Api\Enum\DeliveryState;

/**
 * Delivery report (DLR) of one SMS part.
 */
final class DeliveryReport
{
    /**
     * @param int                  $idState  ID_STATE returned by /send
     * @param DeliveryState|null   $state    Null when the API sends a state this SDK does not know; see $rawState
     * @param string               $rawState Value of the `state` parameter as it came
     * @param string|null          $rawTime  Value of the `time` parameter as it came
     * @param int|null             $errorCode Code of the error, only when it is not 0
     * @param array<array-key, mixed> $hlr   HLR data, only for HLR requests
     * @param array<array-key, mixed> $raw   All parameters of the request
     */
    public function __construct(
        public readonly int $idState,
        public readonly ?DeliveryState $state,
        public readonly string $rawState,
        public readonly ?string $rawTime = null,
        public readonly ?int $errorCode = null,
        public readonly array $hlr = [],
        public readonly array $raw = [],
    ) {}

    public function isDelivered(): bool
    {
        return $this->state === DeliveryState::Delivered;
    }

    public function isFinal(): bool
    {
        return $this->state === null || $this->state->isFinal();
    }

    /**
     * Time of the report. Accepts a Unix timestamp or any date format that PHP understands.
     */
    public function time(?\DateTimeZone $timezone = null): ?\DateTimeImmutable
    {
        if ($this->rawTime === null || $this->rawTime === '') {
            return null;
        }

        try {
            return ctype_digit($this->rawTime)
                ? (new \DateTimeImmutable('@' . $this->rawTime))->setTimezone($timezone ?? new \DateTimeZone('UTC'))
                : new \DateTimeImmutable($this->rawTime, $timezone);
        } catch (\Exception) {
            return null;
        }
    }
}

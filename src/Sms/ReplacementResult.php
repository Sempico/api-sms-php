<?php

declare(strict_types=1);

namespace Sempico\Api\Sms;

use Sempico\Api\Exception\UnexpectedResponseException;

/**
 * Result of /replacement: how the SMS will look after the replacement rules of the account,
 * or why it will be rejected.
 */
final class ReplacementResult
{
    /**
     * @param array<array-key, mixed> $raw Decoded response
     */
    public function __construct(
        public readonly string $phone,
        public readonly bool $allowed,
        public readonly ?string $error = null,
        public readonly ?string $content = null,
        public readonly ?string $senderId = null,
        public readonly ?int $parts = null,
        public readonly ?string $mcc = null,
        public readonly ?string $mnc = null,
        public readonly array $raw = [],
    ) {}

    /**
     * @param array<array-key, mixed> $data
     */
    public static function fromArray(array $data, int $status = 200, string $body = ''): self
    {
        $phone = array_key_first($data);
        $item = $phone !== null ? $data[$phone] : null;

        if (!\is_array($item) || !\array_key_exists('status', $item)) {
            throw new UnexpectedResponseException('unexpected_response', $status, $body, 'Sempico API returned an unknown /replacement response.');
        }

        $replacing = \is_array($item['replacing'] ?? null) ? $item['replacing'] : [];

        return new self(
            phone: (string) $phone,
            allowed: (bool) $item['status'],
            error: self::string($item['error'] ?? null),
            content: self::string($replacing['replacingContent'] ?? null),
            senderId: self::string($replacing['replacingSender'] ?? null),
            parts: is_numeric($replacing['parts'] ?? null) ? (int) $replacing['parts'] : null,
            mcc: self::string($replacing['MCC'] ?? null),
            mnc: self::string($replacing['MNC'] ?? null),
            raw: $data,
        );
    }

    private static function string(mixed $value): ?string
    {
        return \is_scalar($value) ? (string) $value : null;
    }
}

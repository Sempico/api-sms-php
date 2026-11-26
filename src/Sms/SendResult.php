<?php

declare(strict_types=1);

namespace Sempico\Api\Sms;

use Sempico\Api\Exception\UnexpectedResponseException;

/**
 * Result of /send. A long text is split into parts, and every part has its own ID_STATE.
 * Delivery reports come for every part separately.
 */
final class SendResult
{
    /**
     * @param list<int>            $idStates One ID_STATE per part of the SMS
     * @param array<array-key, mixed> $raw   Decoded response
     */
    public function __construct(
        public readonly string $phone,
        public readonly array $idStates,
        public readonly array $raw = [],
    ) {}

    /**
     * ID_STATE of the first (or the only) part.
     */
    public function idState(): int
    {
        return $this->idStates[0];
    }

    public function parts(): int
    {
        return \count($this->idStates);
    }

    public function isMultipart(): bool
    {
        return \count($this->idStates) > 1;
    }

    /**
     * Reads `{"12345678910": 1855153903}` or `{"12345678910": [{"id_state": 1}, {"id_state": 2}]}`.
     *
     * @param array<array-key, mixed> $data
     */
    public static function fromArray(array $data, string $body = ''): self
    {
        foreach ($data as $phone => $value) {
            $ids = [];

            if (\is_int($value) || (\is_string($value) && ctype_digit($value))) {
                $ids[] = (int) $value;
            } elseif (\is_array($value)) {
                foreach ($value as $part) {
                    $id = \is_array($part) ? ($part['id_state'] ?? null) : $part;
                    if (\is_int($id) || (\is_string($id) && ctype_digit($id))) {
                        $ids[] = (int) $id;
                    }
                }
            }

            if ($ids !== []) {
                return new self((string) $phone, $ids, $data);
            }
        }

        throw new UnexpectedResponseException('unexpected_response', 200, $body, 'Sempico API returned no ID_STATE in the /send response.');
    }
}

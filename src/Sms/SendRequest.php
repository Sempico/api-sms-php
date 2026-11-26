<?php

declare(strict_types=1);

namespace Sempico\Api\Sms;

use Sempico\Api\Enum\MessageType;

/**
 * Parameters of one /send request. The object is immutable: every with*() method returns a copy.
 *
 *     $request = SendRequest::create('380501234567', 'SMS', 'Hello!')
 *         ->withSendAt(new DateTimeImmutable('tomorrow 10:00'))
 *         ->withCallbackUrl('https://example.com/sempico/dlr');
 */
final class SendRequest
{
    /**
     * @param string                    $phone       Number in international format, digits only is the safest
     * @param string                    $senderId    Sender ID (originator) of the SMS
     * @param string                    $text        Content of the SMS
     * @param int|null                  $lifetime    How long to try to deliver, seconds (86400 by default on the API side)
     * @param \DateTimeInterface|null   $sendAt      When to send; sent as beginDate and beginTime
     * @param bool|null                 $delivery    Send delivery reports back (TRUE by default on the API side)
     * @param array<string, mixed>|string|null $shortener Settings of the URL shortener for the links in the text
     * @param array<string, scalar>     $extra       Other parameters, sent as they are
     */
    public function __construct(
        public readonly string $phone,
        public readonly string $senderId,
        public readonly string $text,
        public readonly MessageType $type = MessageType::Sms,
        public readonly ?int $lifetime = null,
        public readonly ?\DateTimeInterface $sendAt = null,
        public readonly ?string $callbackUrl = null,
        public readonly ?bool $delivery = null,
        public readonly array|string|null $shortener = null,
        public readonly array $extra = [],
    ) {
        if (trim($phone) === '') {
            throw new \InvalidArgumentException('Phone number must not be empty.');
        }
        if ($lifetime !== null && $lifetime <= 0) {
            throw new \InvalidArgumentException('Lifetime must be a positive number of seconds.');
        }
    }

    public static function create(string $phone, string $senderId, string $text): self
    {
        return new self($phone, $senderId, $text);
    }

    public function withType(MessageType $type): self
    {
        return $this->copy(['type' => $type]);
    }

    public function withLifetime(?int $seconds): self
    {
        return $this->copy(['lifetime' => $seconds]);
    }

    public function withSendAt(?\DateTimeInterface $sendAt): self
    {
        return $this->copy(['sendAt' => $sendAt]);
    }

    public function withCallbackUrl(?string $url): self
    {
        return $this->copy(['callbackUrl' => $url]);
    }

    public function withDelivery(?bool $delivery): self
    {
        return $this->copy(['delivery' => $delivery]);
    }

    /**
     * @param array<string, mixed>|string|null $shortener
     */
    public function withShortener(array|string|null $shortener): self
    {
        return $this->copy(['shortener' => $shortener]);
    }

    /**
     * Adds a parameter that the SDK does not know yet.
     */
    public function withParameter(string $name, string|int|float|bool $value): self
    {
        return $this->copy(['extra' => [$name => $value] + $this->extra]);
    }

    /**
     * Query parameters of /send without the token.
     *
     * @return array<string, mixed>
     */
    public function toQuery(): array
    {
        $query = $this->extra;
        $query['phone'] = $this->phone;
        $query['senderID'] = $this->senderId;
        $query['text'] = $this->text;

        if ($this->type !== MessageType::Sms) {
            $query['type'] = $this->type->value;
        }
        if ($this->lifetime !== null) {
            $query['lifetime'] = $this->lifetime;
        }
        if ($this->sendAt !== null) {
            $query['beginDate'] = $this->sendAt->format('Y-m-d');
            $query['beginTime'] = $this->sendAt->format('H:i:s');
        }
        if ($this->callbackUrl !== null) {
            $query['callback_url'] = $this->callbackUrl;
        }
        if ($this->delivery !== null) {
            $query['delivery'] = $this->delivery ? 'TRUE' : 'FALSE';
        }
        if ($this->shortener !== null) {
            $query['shortener'] = $this->shortener;
        }

        return $query;
    }

    /**
     * @param array{
     *     type?: MessageType,
     *     lifetime?: int|null,
     *     sendAt?: \DateTimeInterface|null,
     *     callbackUrl?: string|null,
     *     delivery?: bool|null,
     *     shortener?: array<string, mixed>|string|null,
     *     extra?: array<string, scalar>,
     * } $changes
     */
    private function copy(array $changes): self
    {
        return new self(
            phone: $this->phone,
            senderId: $this->senderId,
            text: $this->text,
            type: $changes['type'] ?? $this->type,
            lifetime: \array_key_exists('lifetime', $changes) ? $changes['lifetime'] : $this->lifetime,
            sendAt: \array_key_exists('sendAt', $changes) ? $changes['sendAt'] : $this->sendAt,
            callbackUrl: \array_key_exists('callbackUrl', $changes) ? $changes['callbackUrl'] : $this->callbackUrl,
            delivery: \array_key_exists('delivery', $changes) ? $changes['delivery'] : $this->delivery,
            shortener: \array_key_exists('shortener', $changes) ? $changes['shortener'] : $this->shortener,
            extra: $changes['extra'] ?? $this->extra,
        );
    }
}

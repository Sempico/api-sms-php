<?php

declare(strict_types=1);

namespace Sempico\Api\Laravel\Notifications;

use Sempico\Api\Enum\MessageType;
use Sempico\Api\Sms\SendRequest;

/**
 * Message returned by toSempico() of a notification.
 *
 *     public function toSempico(object $notifiable): SempicoMessage
 *     {
 *         return SempicoMessage::create('Your code: 1234')->from('MyShop');
 *     }
 */
final class SempicoMessage
{
    public ?string $senderId = null;
    public MessageType $type = MessageType::Sms;
    public ?int $lifetime = null;
    public ?\DateTimeInterface $sendAt = null;
    public ?string $callbackUrl = null;
    public ?bool $delivery = null;

    /** @var array<string, mixed>|string|null */
    public array|string|null $shortener = null;

    public function __construct(public string $content = '') {}

    public static function create(string $content = ''): self
    {
        return new self($content);
    }

    public function content(string $content): self
    {
        $this->content = $content;

        return $this;
    }

    public function from(string $senderId): self
    {
        $this->senderId = $senderId;

        return $this;
    }

    public function type(MessageType $type): self
    {
        $this->type = $type;

        return $this;
    }

    public function lifetime(int $seconds): self
    {
        $this->lifetime = $seconds;

        return $this;
    }

    public function sendAt(\DateTimeInterface $sendAt): self
    {
        $this->sendAt = $sendAt;

        return $this;
    }

    public function callbackUrl(string $url): self
    {
        $this->callbackUrl = $url;

        return $this;
    }

    public function delivery(bool $delivery = true): self
    {
        $this->delivery = $delivery;

        return $this;
    }

    /**
     * @param array<string, mixed>|string $settings
     */
    public function shortener(array|string $settings): self
    {
        $this->shortener = $settings;

        return $this;
    }

    public function toRequest(string $phone, ?string $defaultSenderId): SendRequest
    {
        $senderId = $this->senderId ?? $defaultSenderId;
        if ($senderId === null || $senderId === '') {
            throw new \LogicException('Sempico sender ID is not set. Call from() or set SEMPICO_SENDER_ID.');
        }

        return new SendRequest(
            phone: $phone,
            senderId: $senderId,
            text: $this->content,
            type: $this->type,
            lifetime: $this->lifetime,
            sendAt: $this->sendAt,
            callbackUrl: $this->callbackUrl,
            delivery: $this->delivery,
            shortener: $this->shortener,
        );
    }
}

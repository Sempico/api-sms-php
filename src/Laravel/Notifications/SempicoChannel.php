<?php

declare(strict_types=1);

namespace Sempico\Api\Laravel\Notifications;

use Illuminate\Notifications\Notification;
use Sempico\Api\SempicoClient;
use Sempico\Api\Sms\SendRequest;
use Sempico\Api\Sms\SendResult;

/**
 * Notification channel "sempico".
 *
 * The phone number comes from routeNotificationForSempico() of the notifiable,
 * or from its phone attribute.
 */
final class SempicoChannel
{
    public function __construct(
        private readonly SempicoClient $client,
        private readonly ?string $defaultSenderId = null,
    ) {}

    public function send(object $notifiable, Notification $notification): ?SendResult
    {
        if (!method_exists($notification, 'toSempico')) {
            throw new \LogicException(sprintf('Notification %s must have a toSempico() method.', $notification::class));
        }

        $phone = $this->phone($notifiable, $notification);
        if ($phone === null || $phone === '') {
            return null;
        }

        $message = $notification->toSempico($notifiable);

        $request = match (true) {
            $message instanceof SendRequest => $message,
            $message instanceof SempicoMessage => $message->toRequest($phone, $this->defaultSenderId),
            \is_string($message) => SempicoMessage::create($message)->toRequest($phone, $this->defaultSenderId),
            default => throw new \LogicException('toSempico() must return SempicoMessage, SendRequest or string.'),
        };

        return $this->client->sms()->send($request);
    }

    private function phone(object $notifiable, Notification $notification): ?string
    {
        if (method_exists($notifiable, 'routeNotificationFor')) {
            $route = $notifiable->routeNotificationFor('sempico', $notification);
            if (\is_string($route) || \is_int($route)) {
                return (string) $route;
            }
        }

        $phone = $notifiable->phone ?? null;

        return \is_string($phone) || \is_int($phone) ? (string) $phone : null;
    }
}

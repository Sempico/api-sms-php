<p align="center">
  <a href="https://sempico.solutions">
    <picture>
      <source media="(prefers-color-scheme: dark)" srcset="../art/logo-on-dark.png">
      <img src="../art/logo-on-light.png" alt="Sempico Solutions" width="160" height="45">
    </picture>
  </a>
</p>

# Laravel

Supported: Laravel 11, 12 and 13.

The package registers itself through package auto-discovery. It includes:

- `SempicoClient` in the container, and the `Sempico` facade
- the `sempico` notification channel
- an optional route for delivery reports that fires `DeliveryReportReceived`

## Installation

```bash
composer require sempico/api-sms-php
php artisan vendor:publish --tag=sempico-config   # optional, creates config/sempico.php
```

`.env`:

```dotenv
SEMPICO_TOKEN=your-token-from-the-web-app
SEMPICO_SENDER_ID=MyShop

# Delivery reports
SEMPICO_WEBHOOK_ENABLED=true
SEMPICO_WEBHOOK_PATH=sempico/dlr
SEMPICO_WEBHOOK_KEY=security-key-from-the-web-app
SEMPICO_WEBHOOK_CONFIRMATION=false
```

Other settings: `SEMPICO_BASE_URI`, `SEMPICO_TIMEOUT` (default 30), `SEMPICO_CONNECT_TIMEOUT` (default 10).

## Sending

With the facade:

```php
use Sempico\Api\Laravel\Facades\Sempico;

$result = Sempico::sms()->sendText('380501234567', 'MyShop', 'Your code: 1234');
```

With dependency injection:

```php
use Sempico\Api\Sms\SendRequest;
use Sempico\Api\Sms\SmsService;

final class SendPromo
{
    public function __construct(private readonly SmsService $sms) {}

    public function __invoke(string $phone): int
    {
        $result = $this->sms->send(
            SendRequest::create($phone, 'MyShop', 'Sale starts tomorrow!')
                ->withSendAt(now()->addDay()->setTime(10, 0))
                ->withCallbackUrl(route('sempico.dlr')),
        );

        return $result->idState();
    }
}
```

## Notifications

```php
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Sempico\Api\Laravel\Notifications\SempicoMessage;

final class LoginCode extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly string $code) {}

    public function via(object $notifiable): array
    {
        return ['sempico'];
    }

    public function toSempico(object $notifiable): SempicoMessage
    {
        return SempicoMessage::create("Your code: {$this->code}")
            ->from('MyShop')          // optional, SEMPICO_SENDER_ID is used by default
            ->lifetime(300);
    }
}
```

`toSempico()` may return a `SempicoMessage`, a ready `SendRequest`, or a string.

The phone number is taken from `routeNotificationForSempico()` of the notifiable model, or from its `phone` attribute:

```php
class User extends Authenticatable
{
    use Notifiable;

    public function routeNotificationForSempico(Notification $notification): ?string
    {
        return $this->phone_number;
    }
}

$user->notify(new LoginCode('1234'));
```

Without a model:

```php
use Illuminate\Support\Facades\Notification;

Notification::route('sempico', '380501234567')->notify(new LoginCode('1234'));
```

The channel returns a `SendResult`. Laravel passes it to the `NotificationSent` event as `$event->response`, so you can store the `idState()`:

```php
use Illuminate\Notifications\Events\NotificationSent;
use Sempico\Api\Sms\SendResult;

Event::listen(function (NotificationSent $event) {
    if ($event->channel === 'sempico' && $event->response instanceof SendResult) {
        SmsLog::create(['id_state' => $event->response->idState(), 'phone' => $event->response->phone]);
    }
});
```

Errors are thrown as exceptions (see [errors.md](errors.md)). With `ShouldQueue` a failed job is retried by the queue. Do not retry `InvalidPhoneException`, `InsufficientFundsException` or `AuthenticationException`: they fail again until something changes.

## Delivery reports

With `SEMPICO_WEBHOOK_ENABLED=true` the package registers `GET /sempico/dlr` (route name `sempico.dlr`). Set this URL in the Web app, or pass `route('sempico.dlr')` as the callback URL.

The route:

1. checks the `API_KEY` header against `SEMPICO_WEBHOOK_KEY` and answers 403 when it is wrong;
2. fires `Sempico\Api\Laravel\Events\DeliveryReportReceived`;
3. answers 200 with `OK`, or with the `id_state` when `SEMPICO_WEBHOOK_CONFIRMATION=true`.

Listener:

```php
use Sempico\Api\Laravel\Events\DeliveryReportReceived;

final class UpdateSmsStatus
{
    public function handle(DeliveryReportReceived $event): void
    {
        $report = $event->report;

        SmsLog::where('id_state', $report->idState)->update([
            'state' => $report->rawState,         // DELIVRD, UNDELIV, EXPIRED, ENROUTE
            'error_code' => $report->errorCode,
            'delivered_at' => $report->isDelivered() ? $report->time() : null,
        ]);
    }
}
```

Laravel 11+ finds listeners in `app/Listeners` automatically.

Keep the listener fast: Sempico waits for the answer. Put heavy work into a queued listener (`implements ShouldQueue`).

Add middleware to the route in `config/sempico.php`, for example `'middleware' => ['throttle:600,1']`.

**Before going live**, check that your web server passes the `API_KEY` header: see [webhooks.md](webhooks.md#web-server-settings).

## Testing

Replace the client with one that uses a fake transport:

```php
use Sempico\Api\Http\Response;
use Sempico\Api\Http\TransportInterface;
use Sempico\Api\SempicoClient;

$this->app->instance(SempicoClient::class, new SempicoClient('test', new class implements TransportInterface {
    public function get(string $url, array $headers = []): Response
    {
        return new Response(200, '{"380501234567": 1}');
    }
}));
```

To test only that a notification was sent, use `Notification::fake()` as usual.

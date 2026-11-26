<p align="center">
  <a href="https://sempico.solutions">
    <picture>
      <source media="(prefers-color-scheme: dark)" srcset="../art/logo-on-dark.png">
      <img src="../art/logo-on-light.png" alt="Sempico Solutions" width="160" height="45">
    </picture>
  </a>
</p>

# Symfony

Supported: Symfony 6.4 and newer. No bundle is needed: the SDK classes are configured as services.

## Installation

```bash
composer require sempico/api-sms-php
```

`.env.local`:

```dotenv
SEMPICO_TOKEN=your-token-from-the-web-app
SEMPICO_SENDER_ID=MyShop
SEMPICO_WEBHOOK_KEY=security-key-from-the-web-app
```

## Services

`config/services.yaml`:

```yaml
services:
    Sempico\Api\Config:
        arguments:
            $token: '%env(SEMPICO_TOKEN)%'
            # $timeout: 30
            # $connectTimeout: 10

    Sempico\Api\SempicoClient:
        arguments:
            $config: '@Sempico\Api\Config'
            # Optional: use Symfony HttpClient through PSR-18 (composer require symfony/http-client nyholm/psr7)
            # $transport: '@Sempico\Api\Http\Psr18Transport'

    Sempico\Api\Sms\SmsService:
        factory: ['@Sempico\Api\SempicoClient', 'sms']

    Sempico\Api\Webhook\DlrHandler:
        arguments:
            $apiKey: '%env(default::SEMPICO_WEBHOOK_KEY)%'
            $confirmationMode: false

    # Optional PSR-18 transport
    # Sempico\Api\Http\Psr18Transport:
    #     arguments:
    #         $client: '@Psr\Http\Client\ClientInterface'
    #         $requestFactory: '@Psr\Http\Message\RequestFactoryInterface'
```

## Sending

```php
use Sempico\Api\Exception\SempicoException;
use Sempico\Api\Sms\SmsService;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final class OrderNotifier
{
    public function __construct(
        private readonly SmsService $sms,
        #[Autowire(env: 'SEMPICO_SENDER_ID')]
        private readonly string $senderId,
    ) {}

    public function orderShipped(string $phone, string $orderId): ?int
    {
        try {
            return $this->sms->sendText($phone, $this->senderId, "Order {$orderId} is shipped")->idState();
        } catch (SempicoException) {
            return null;
        }
    }
}
```

## Sending with Messenger

Send SMS in the background and let Messenger retry only network errors:

```php
use Sempico\Api\Exception\ApiException;
use Sempico\Api\Sms\SmsService;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;

final class SendSms
{
    public function __construct(public readonly string $phone, public readonly string $text) {}
}

#[AsMessageHandler]
final class SendSmsHandler
{
    public function __construct(private readonly SmsService $sms) {}

    public function __invoke(SendSms $message): void
    {
        try {
            $this->sms->sendText($message->phone, 'MyShop', $message->text);
        } catch (ApiException $e) {
            // The API rejected the SMS: a retry will not help.
            throw new UnrecoverableMessageHandlingException($e->getMessage(), 0, $e);
        }
        // TransportException is thrown on: Messenger retries it.
    }
}
```

## Delivery reports

```php
use Sempico\Api\Exception\InvalidWebhookException;
use Sempico\Api\Webhook\DlrHandler;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class SempicoDlrController
{
    public function __construct(private readonly DlrHandler $handler) {}

    #[Route('/sempico/dlr', name: 'sempico_dlr', methods: ['GET'])]
    public function __invoke(Request $request): Response
    {
        try {
            $report = $this->handler->parse($request->query->all(), $request->headers->all());
        } catch (InvalidWebhookException $e) {
            return new Response('Bad request', $e->getCode() === 403 ? 403 : 400);
        }

        // $report->idState, $report->state, $report->errorCode ...
        // Dispatch a message or an event here; keep the controller fast.

        return new Response($this->handler->responseBody($report), 200, ['Content-Type' => 'text/plain']);
    }
}
```

If the route is behind a firewall, allow anonymous access to `^/sempico/dlr` in `security.yaml`.

**Before going live**, check that your web server passes the `API_KEY` header: see [webhooks.md](webhooks.md#web-server-settings).

## Symfony Notifier

The SDK does not include a Notifier transport yet. Until then, use `SmsService` directly or through Messenger, as shown above.

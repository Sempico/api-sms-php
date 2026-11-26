<p align="center">
  <a href="https://sempico.solutions">
    <picture>
      <source media="(prefers-color-scheme: dark)" srcset="../art/logo-on-dark.png">
      <img src="../art/logo-on-light.png" alt="Sempico Solutions" width="160" height="45">
    </picture>
  </a>
</p>

# Yii2

Supported: Yii 2.0.50 and newer on PHP 8.2+.

The package includes:

- `Sempico\Api\Yii2\Sempico`, an application component
- `Sempico\Api\Yii2\DlrAction`, an action that receives delivery reports
- the `Sempico::EVENT_DELIVERY_REPORT` event with `DeliveryReportEvent`

## Installation

```bash
composer require sempico/api-sms-php
```

`config/web.php` (and `config/console.php` if you send SMS from console commands or queue workers):

```php
'components' => [
    'sempico' => [
        'class' => \Sempico\Api\Yii2\Sempico::class,
        'token' => $_ENV['SEMPICO_TOKEN'],
        'senderId' => 'MyShop',                       // default sender

        // Delivery reports
        'webhookApiKey' => $_ENV['SEMPICO_WEBHOOK_KEY'] ?? null,
        'webhookConfirmation' => false,               // true if the confirmation mode is enabled

        // Optional
        // 'timeout' => 30.0,
        // 'connectTimeout' => 10.0,
    ],
],
```

For IDE autocompletion of `Yii::$app->sempico`, add to your `Yii` class stub, or to a `@property` docblock of your application class:

```php
/**
 * @property \Sempico\Api\Yii2\Sempico $sempico
 */
```

## Sending

```php
// Text with the default sender
$result = Yii::$app->sempico->send('380501234567', 'Your code: 1234');

// Another sender
$result = Yii::$app->sempico->send('380501234567', 'Hello', 'OtherName');

$result->idState(); // keep it to match delivery reports
```

All parameters:

```php
use Sempico\Api\Enum\MessageType;
use Sempico\Api\Sms\SendRequest;

$result = Yii::$app->sempico->send(
    SendRequest::create('380501234567', 'MyShop', 'Sale starts tomorrow!')
        ->withSendAt(new DateTimeImmutable('tomorrow 10:00'))
        ->withCallbackUrl(Url::to(['sms/dlr'], 'https'))
        ->withType(MessageType::Sms),
);
```

Check replacement rules:

```php
$check = Yii::$app->sempico->sms->checkReplacement('380501234567', 'MyShop', 'Hello');
```

Handle errors:

```php
use Sempico\Api\Exception\InvalidPhoneException;
use Sempico\Api\Exception\SempicoException;

try {
    Yii::$app->sempico->send($model->phone, $text);
} catch (InvalidPhoneException $e) {
    $model->addError('phone', Yii::t('app', 'The phone number is not correct.'));
} catch (SempicoException $e) {
    Yii::error('SMS was not sent: ' . $e->getMessage(), 'sempico');
}
```

## Delivery reports

Add the action to a controller:

```php
namespace app\controllers;

use Sempico\Api\Webhook\DeliveryReport;
use Sempico\Api\Yii2\DlrAction;
use yii\web\Controller;

class SmsController extends Controller
{
    public function actions(): array
    {
        return [
            'dlr' => [
                'class' => DlrAction::class,
                'onReport' => static function (DeliveryReport $report): void {
                    SmsLog::updateAll(
                        ['state' => $report->rawState, 'error_code' => $report->errorCode],
                        ['id_state' => $report->idState],
                    );
                },
            ],
        ];
    }
}
```

With pretty URLs the address is `https://your.site/sms/dlr`. Set it in the Web app or pass it as the callback URL.

The action:

1. checks the `API_KEY` header against `webhookApiKey` and answers 403 when it is wrong;
2. calls `onReport` and fires `Sempico::EVENT_DELIVERY_REPORT`;
3. answers 200 with `OK`, or with the `id_state` when `webhookConfirmation` is true.

Reports come with `GET`, so CSRF validation does not get in the way. If the controller has `AccessControl`, allow the `dlr` action for guests.

Instead of `onReport` you can listen to the event, for example in the bootstrap of a module:

```php
use Sempico\Api\Yii2\DeliveryReportEvent;
use Sempico\Api\Yii2\Sempico;

Yii::$app->sempico->on(Sempico::EVENT_DELIVERY_REPORT, static function (DeliveryReportEvent $event): void {
    Yii::$app->queue->push(new UpdateSmsStatusJob(['idState' => $event->report->idState, 'state' => $event->report->rawState]));
});
```

**Before going live**, check that your web server passes the `API_KEY` header: see [webhooks.md](webhooks.md#web-server-settings).

## Sending from a queue

```php
class SendSmsJob extends \yii\base\BaseObject implements \yii\queue\JobInterface
{
    public string $phone;
    public string $text;

    public function execute($queue): void
    {
        Yii::$app->sempico->send($this->phone, $this->text);
    }
}

Yii::$app->queue->push(new SendSmsJob(['phone' => '380501234567', 'text' => 'Hello']));
```

The `sempico` component must be configured in `config/console.php` for the queue worker.

## Testing

```php
use Sempico\Api\Http\Response;
use Sempico\Api\Http\TransportInterface;
use Sempico\Api\SempicoClient;

Yii::$app->sempico->setClient(new SempicoClient('test', new class implements TransportInterface {
    public function get(string $url, array $headers = []): Response
    {
        return new Response(200, '{"380501234567": 1}');
    }
}));
```

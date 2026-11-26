<p align="center">
  <a href="https://sempico.solutions">
    <picture>
      <source media="(prefers-color-scheme: dark)" srcset="../art/logo-on-dark.png">
      <img src="../art/logo-on-light.png" alt="Sempico Solutions" width="160" height="45">
    </picture>
  </a>
</p>

# Plain PHP and PSR-7 frameworks

## Plain PHP

```php
require __DIR__ . '/vendor/autoload.php';

use Sempico\Api\Exception\SempicoException;
use Sempico\Api\SempicoClient;

$sempico = new SempicoClient(getenv('SEMPICO_TOKEN'));

try {
    $result = $sempico->sms()->sendText('380501234567', 'MyShop', 'Hello!');
    echo 'Sent, ID_STATE: ' . $result->idState();
} catch (SempicoException $e) {
    echo 'Not sent: ' . $e->getMessage();
}
```

### Delivery reports

`dlr.php`, the address you set as the callback URL:

```php
require __DIR__ . '/vendor/autoload.php';

use Sempico\Api\Webhook\DeliveryReport;
use Sempico\Api\Webhook\DlrHandler;

$handler = new DlrHandler(apiKey: getenv('SEMPICO_WEBHOOK_KEY') ?: null);

$handler->handleGlobals(static function (DeliveryReport $report): void {
    $pdo = new PDO(getenv('DATABASE_DSN'));
    $pdo->prepare('UPDATE sms_log SET state = ?, error_code = ? WHERE id_state = ?')
        ->execute([$report->rawState, $report->errorCode, $report->idState]);
});
```

`handleGlobals()` answers 403 to a wrong `API_KEY`, 400 to a request without a report, and 200 with `OK` (or with the `id_state` in the confirmation mode) after your callback.

To control the answer yourself, use `fromGlobals()` and `responseBody()`.

## PSR-7 frameworks

Slim, Mezzio, Spiral and other frameworks that pass a `Psr\Http\Message\ServerRequestInterface` can use `parseRequest()`.

### Slim 4

```php
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Sempico\Api\Exception\InvalidWebhookException;
use Sempico\Api\SempicoClient;
use Sempico\Api\Webhook\DlrHandler;

$sempico = new SempicoClient(getenv('SEMPICO_TOKEN'));
$dlr = new DlrHandler(getenv('SEMPICO_WEBHOOK_KEY') ?: null);

$app->post('/orders/{id}/notify', function (ServerRequestInterface $request, ResponseInterface $response, array $args) use ($sempico) {
    $result = $sempico->sms()->sendText('380501234567', 'MyShop', "Order {$args['id']} is ready");
    $response->getBody()->write((string) $result->idState());

    return $response;
});

$app->get('/sempico/dlr', function (ServerRequestInterface $request, ResponseInterface $response) use ($dlr) {
    try {
        $report = $dlr->parseRequest($request);
    } catch (InvalidWebhookException $e) {
        return $response->withStatus($e->getCode() === 403 ? 403 : 400);
    }

    // save $report ...

    $response->getBody()->write($dlr->responseBody($report));

    return $response->withHeader('Content-Type', 'text/plain');
});
```

## Other frameworks

The SDK has no dependencies on a framework. For any framework:

1. Create one `SempicoClient` (a singleton in the container) with the token from the environment.
2. Inject `SmsService` (`$client->sms()`) where you send SMS.
3. For delivery reports, create a `DlrHandler` and call `parse($queryParams, $headers)` from a GET route. Answer with `responseBody($report)`.

For CodeIgniter 4, CakePHP and Laminas MVC the steps are the same: put the client into a service and call `DlrHandler::parse()` with the query parameters and headers of the request object.

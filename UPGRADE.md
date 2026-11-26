<p align="center">
  <a href="https://sempico.solutions">
    <picture>
      <source media="(prefers-color-scheme: dark)" srcset="art/logo-on-dark.png">
      <img src="art/logo-on-light.png" alt="Sempico Solutions" width="160" height="45">
    </picture>
  </a>
</p>

# Upgrading from 1.x to 2.0

## Requirements

- PHP 8.2 or newer (was 8.0).

## Your code keeps working

`Sms::send()`, `Sms::replacement()` and `Sms::refactore()` are still there and return the same array as in 1.x. They are deprecated and will be removed in 3.0.

## Moving to the new API

Before:

```php
use Sempico\Api\Sms;

$result = Sms::send([
    'token'    => $token,
    'phone'    => '380501234567',
    'senderID' => 'MyShop',
    'text'     => 'Hello',
    'callback_url' => 'https://example.com/dlr',
]);

if ($result['http_code'] === 200) {
    $data = json_decode($result['result'], true);
    $idState = $data['380501234567'];
} else {
    // parse the error yourself
}
```

After:

```php
use Sempico\Api\Exception\SempicoException;
use Sempico\Api\SempicoClient;
use Sempico\Api\Sms\SendRequest;

$sempico = new SempicoClient($token); // create once, reuse

try {
    $result = $sempico->sms()->send(
        SendRequest::create('380501234567', 'MyShop', 'Hello')
            ->withCallbackUrl('https://example.com/dlr'),
    );
    $idState = $result->idState();
} catch (SempicoException $e) {
    // $e is a specific class, see docs/errors.md
}
```

| 1.x | 2.0 |
|---|---|
| `Sms::send([...])` | `$sempico->sms()->send(SendRequest)` or `->sendText($phone, $sender, $text)` |
| `Sms::refactore([...])`, `Sms::replacement([...])` | `$sempico->sms()->checkReplacement($phone, $sender, $text)` |
| `'token' => ...` in every call | `new SempicoClient($token)` once |
| `'type' => 'flashsms'` | `->withType(MessageType::FlashSms)` |
| `'beginDate'`, `'beginTime'` | `->withSendAt(DateTimeInterface)` |
| `'lifetime'`, `'callback_url'`, `'delivery'`, `'shortener'` | `->withLifetime()`, `->withCallbackUrl()`, `->withDelivery(bool)`, `->withShortener()` |
| `$result['http_code']`, `$result['request_error']` | exceptions |
| `json_decode($result['result'])` | `SendResult`: `phone`, `idStates`, `idState()`, `parts()` |
| Own DLR script | `DlrHandler`, or the Laravel / Yii2 integration |

# Sempico SMS API — PHP client

PHP client for the [Sempico Solutions](https://sempico.solutions) SMS HTTP API: send SMS, HLR and MNP requests and receive delivery reports (DLR).

API reference: https://api.sempico.solutions/desc/

> **1.x is in maintenance mode.** Version 2.x has typed requests and responses, exceptions, a DLR webhook handler and Laravel / Yii2 integrations.

## Requirements

- PHP 8.0+ with the `curl` and `json` extensions
- A Sempico account and an API token from the Web app

## Installation

```bash
composer require sempico/api-sms-php:^1.0
```

## Usage

```php
use Sempico\Api\Sms;

// Send SMS
$result = Sms::send([
    'token'        => 'YOUR_TOKEN',                // required, token created in the Web app
    'phone'        => '12345678910',               // required, number in international format
    'senderID'     => 'SMS',                       // required, sender name
    'text'         => 'Hello world',               // required, content of the SMS
    'type'         => 'sms',                       // sms (default), flashsms, wappush, vcard, hlr, mnp
    'lifetime'     => 86400,                       // how long to try to deliver, seconds
    'beginDate'    => '2026-10-01',                // YYYY-MM-DD, today by default
    'beginTime'    => '15:15:15',                  // HH:MM:SS, now by default
    'delivery'     => 'TRUE',                      // send DLR back
    'callback_url' => 'https://example.com/dlr',   // where to send DLR
]);

// $result = ['result' => '{"12345678910":1855153903}', 'http_code' => 200, 'request_error' => '']
$data = json_decode($result['result'], true);

// Check replacement rules of SMS data
$result = Sms::replacement([
    'token'    => 'YOUR_TOKEN',
    'phone'    => '12345678910',
    'senderID' => 'SMS',
    'text'     => 'Hello world',
]);
```

`Sms::refactore()` still works and is an alias of `Sms::replacement()`. It is deprecated.

## License

MIT, © Sempico Solutions

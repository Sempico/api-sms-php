<p align="center">
  <a href="https://sempico.solutions">
    <picture>
      <source media="(prefers-color-scheme: dark)" srcset="../art/logo-on-dark.png">
      <img src="../art/logo-on-light.png" alt="Sempico Solutions" width="160" height="45">
    </picture>
  </a>
</p>

# Delivery reports (DLR)

Sempico sends the state of every SMS part with a `GET` request to:

- the `callback_url` of the `/send` request, or
- the callback URL in the settings of the account, if `callback_url` is not set.

Reports are sent only when `delivery` is not `FALSE`.

## Parameters

| Parameter | In `DeliveryReport` | Description |
|---|---|---|
| `id_state` | `$idState` | ID_STATE returned by `/send`. A long SMS has one ID per part, and one report per part. |
| `state` | `$state` (`DeliveryState` or null), `$rawState` | `DELIVRD`, `UNDELIV`, `EXPIRED`, `ENROUTE` |
| `time` | `$rawTime`, `time()` | Time of the state |
| `error` | `$errorCode` | Error code, only when it is not 0 |
| `hlr[...]` | `$hlr` | HLR data, only for HLR requests |

`ENROUTE` is not final: a final report follows. `isFinal()` is true for the other states.

If Sempico adds a new state, `$state` is `null` and the value stays in `$rawState`, so no report is lost.

## Security key

When a security key is set for the account in the Web app, Sempico sends it in the `API_KEY` header. Pass the same key to `DlrHandler`:

```php
$handler = new DlrHandler(apiKey: getenv('SEMPICO_WEBHOOK_KEY'));
```

A request with a wrong or no key gets an `InvalidWebhookException` with code 403. The key is compared in constant time.

Always set a key: without it anyone who knows the URL can send fake reports.

## Confirmation mode

When the confirmation mode is enabled for the account, Sempico treats a report as received only if the body of the answer is the `id_state` of the report. Turn it on in `DlrHandler` too:

```php
$handler = new DlrHandler(apiKey: $key, confirmationMode: true);
echo $handler->responseBody($report); // "1855153903"
```

Without the confirmation mode the body is `OK`. An answer with HTTP 200 means the report was received.

## Web server settings

The header is named `API_KEY`, with an underscore. **Common web servers drop such headers by default**, so the key check fails with 403 although the key is right.

**nginx** ignores headers with underscores. Enable them in the `server` block:

```nginx
server {
    underscores_in_headers on;
    # ...
}
```

**Apache 2.4** does not pass headers with underscores to PHP-FPM/CGI. Pass it explicitly:

```apache
RewriteEngine On
RewriteCond %{HTTP:API_KEY} (.+)
RewriteRule .* - [E=HTTP_API_KEY:%1]
```

**Cloud load balancers and CDNs** may drop it too. Check the logs of the first report after going live.

Test it from the command line:

```bash
curl -i -H 'API_KEY: your-key' 'https://your.site/sempico/dlr?id_state=1&state=DELIVRD&time=1764150000'
```

The answer must be `200` with `OK` (or `1` in the confirmation mode). With a wrong key it must be `403`.

## Good practice

- Answer fast. Save the report or put it into a queue, and do the rest later.
- Reports may come more than once. Make the update idempotent, for example `UPDATE ... WHERE id_state = ?`.
- Store the ID_STATE of every part (`SendResult::$idStates`), not only the first one.

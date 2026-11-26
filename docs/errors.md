<p align="center">
  <a href="https://sempico.solutions">
    <picture>
      <source media="(prefers-color-scheme: dark)" srcset="../art/logo-on-dark.png">
      <img src="../art/logo-on-light.png" alt="Sempico Solutions" width="160" height="45">
    </picture>
  </a>
</p>

# Errors

Every exception of the SDK implements `Sempico\Api\Exception\SempicoException`.

```
SempicoException (interface)
├── TransportException            network error, timeout, TLS: the API was not reached or did not answer
├── InvalidWebhookException       delivery report with a wrong API_KEY (code 403) or without parameters (code 400)
└── ApiException                  the API answered with an error
    ├── AuthenticationException
    ├── AccessDeniedException
    ├── DailyLimitException
    ├── ValidationException
    ├── InsufficientFundsException
    ├── InvalidPhoneException
    ├── RoutingException
    ├── BlockedContentException
    └── UnexpectedResponseException
```

`ApiException` has:

- `getErrorCode()`: the `error` value from the API
- `getHttpStatus()`: the HTTP status, also returned by `getCode()`
- `getResponseBody()`: the raw body

## Error codes

| HTTP | `error` | Exception | Reason | Retry? |
|---|---|---|---|---|
| 401 | `Incorrect token` | `AuthenticationException` | The token is wrong or does not belong to an active client | No |
| 403 | `IP is not in WhiteList` | `AccessDeniedException` | The account has a list of allowed IPs, and the request came from another IP | No |
| 403 | `You are not allowed to send via API` | `AccessDeniedException` | Sending via API is not enabled for the account | No |
| 403 | `API is not available` | `AccessDeniedException` | The tariff plan does not include the API | No |
| 400 | `Rejected by daily limit` | `DailyLimitException` | The daily limit of the account is reached | Tomorrow |
| 400 | `Incorrect data`, `No data`, `Invalid Request` | `ValidationException` | Parameters are missing or wrong | No |
| 400 | `no_money` | `InsufficientFundsException` | Not enough money on the balance | After top-up |
| 400 | `incorrect_phone` | `InvalidPhoneException` | The number is empty or not correct | No |
| 400 | `incorrect_phone_length` | `InvalidPhoneException` | The length of the number is wrong for the country | No |
| 400 | `no_mcc_mnc` | `InvalidPhoneException` | The destination cannot be found by this number | No |
| 400 | `phone_in_black_list` | `InvalidPhoneException` | The number is in the Black list | No |
| 400 | `undefined_code` | `InvalidPhoneException` | The code of the destination is not defined | No |
| 400 | `no_active_aggregator` | `RoutingException` | No active route to this destination | Later |
| 400 | `no_source_price` | `RoutingException` | No price of the route to this destination | Later |
| 400 | `no_client_price` | `RoutingException` | The client has no price for this destination | No |
| 400 | `blocked_originator` | `BlockedContentException` | The sender ID is blocked | No |
| 400 | `blocked_shortener_rule` | `BlockedContentException` | The text was blocked by the rules of the URL shortener | No |
| any | other | `ApiException` (401 → `AuthenticationException`, 403 → `AccessDeniedException`) | A code this SDK does not know yet | — |
| 2xx | — | `UnexpectedResponseException` | The body is not JSON or has no ID_STATE | — |
| 5xx | — | `ApiException`, code `http_5xx` | Server error | Yes, with care |

## TransportException and retries

`TransportException` means the SDK did not get an answer. The SMS **may have been created** (for example, a timeout after the API accepted it). Resending can send the SMS twice. For one-time codes it is usually acceptable. For marketing messages, log the case and check it in the Web app before resending.

## Note

At the time of writing, the API answers a wrong token with `400 Incorrect data` (a `ValidationException`), not with `401 Incorrect token`. Catch both if you check the token at start-up.

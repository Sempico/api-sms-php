<p align="center">
  <a href="https://sempico.solutions">
    <picture>
      <source media="(prefers-color-scheme: dark)" srcset="art/logo-on-dark.png">
      <img src="art/logo-on-light.png" alt="Sempico Solutions" width="160" height="45">
    </picture>
  </a>
</p>

# Changelog

All notable changes to this project are documented in this file.
The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project follows [Semantic Versioning](https://semver.org/).

## [2.0.0] - 2026-11-26

### Added
- `SempicoClient` with `sms()->send()`, `sms()->sendText()` and `sms()->checkReplacement()`.
- Immutable `SendRequest` with all `/send` parameters, including `shortener` and `withSendAt()`.
- `SendResult` for single-part and multi-part responses, and `ReplacementResult`.
- `MessageType` and `DeliveryState` enums.
- Exceptions for every API error, under the `SempicoException` interface.
- `DlrHandler` for delivery reports: `API_KEY` check in constant time, confirmation mode, PSR-7 support.
- Transports: `CurlTransport` (default) and `Psr18Transport` for any PSR-18 client. The token is hidden from `var_dump()` and error messages.
- Laravel integration: service provider, `Sempico` facade, `sempico` notification channel, DLR route and `DeliveryReportReceived` event.
- Yii2 integration: `Sempico` component, `DlrAction`, `EVENT_DELIVERY_REPORT`.
- Guides for Laravel, Yii2, Symfony, Slim / PSR-7 and plain PHP.
- PHPUnit tests, PHPStan at max level, PHP-CS-Fixer and GitHub Actions.

### Changed
- PHP 8.2 or newer is required.

### Deprecated
- `Sms` and `ApiClient`. They work as in 1.x and will be removed in 3.0. See UPGRADE.md.

## [1.0.5] - 2026-11-26

### Security
- TLS certificate and host verification are enabled. They were disabled before.

### Added
- Connect timeout (10 s) and request timeout (30 s).
- `User-Agent: sempico-php/<version>` header.
- `Sms::replacement()`, with the same name as the API method.
- `php`, `ext-curl` and `ext-json` requirements in `composer.json`.

### Deprecated
- `Sms::refactore()`. Use `Sms::replacement()`.

### Removed
- The unused `curl/curl` dependency.
- The `version` field in `composer.json`. Versions come from git tags.
- IDE files and `composer.lock` from the repository.

### Fixed
- Examples in README (`type`, `senderID`).

[2.0.0]: https://github.com/Sempico/api-sms-php/compare/1.0.5...2.0.0
[1.0.5]: https://github.com/Sempico/api-sms-php/compare/1.0.4...1.0.5

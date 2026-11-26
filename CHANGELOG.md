# Changelog

All notable changes to this project are documented in this file.
The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project follows [Semantic Versioning](https://semver.org/).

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

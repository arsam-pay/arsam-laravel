# Changelog

All notable changes to `arsam/laravel` will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.1] - 2026-12-26

### Security
- Enforced HTTPS when API keys are configured in `ArsamClient.php`, added explicit `User-Agent` header, and pinned `permissions: contents: read` in CI workflow.

## [1.0.0] - 2026-12-21

### Added
- Initial release of the official Arsam Laravel SDK (`arsam/laravel`) supporting **Laravel 12.x / 13.x** and **PHP 8.3+**.
- Full coverage of all 14 Arsam M2M API `v1` endpoints:
  - System & Lookup: `Arsam::info()`, `Arsam::find($publicId)`
  - Identity: `shahkar()`, `kyc()`, `nationalCard()`, `fida()`
  - Banking: `card()`, `cardToIban()`, `iban()`, `ibanOwner()`, `cardMobileMatch()`
  - Corporate (KYB): `companyInfo()`, `companySignature()`
  - Postal: `postalCode()`
- Strict typing (`declare(strict_types=1)`), `final readonly` DTOs, and `InquiryStatusEnum`.
- Typed RFC 9457 Problem Details exception hierarchy.
- Safe auto-retry policy (enabled only for `GET` requests and `POST` requests with `Idempotency-Key`).
- Multi-business key override via immutable `Arsam::withApiKey($businessKey)`.
- Pest 4 feature & architecture test suite with **100.0%** line coverage.

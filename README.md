# Arsam Laravel SDK (`arsam/laravel`)

[![Tests](https://github.com/arsam-pay/arsam-laravel/actions/workflows/tests.yml/badge.svg)](https://github.com/arsam-pay/arsam-laravel/actions/workflows/tests.yml)
[![PHP Version](https://img.shields.io/badge/php-8.3%2B-777bb4?style=flat-square)](https://www.php.net/)
[![Laravel](https://img.shields.io/badge/laravel-12.x%20%7C%2013.x-ff2d20?style=flat-square)](https://laravel.com/)
[![Coverage](https://img.shields.io/badge/coverage-100%25-10b981?style=flat-square)](#package-development--quality-checks)
[![License: MIT](https://img.shields.io/badge/license-MIT-0d9488?style=flat-square)](LICENSE)

Official modern Laravel SDK for the **Arsam M2M Fintech & Identity Verification API (`v1`)**. Built for **Laravel 12.x / 13.x** and **PHP 8.3+** with strict typing, `final readonly` DTOs, backed enums, typed RFC 9457 exceptions, and safe retry semantics.

> **Documentation:**
> - **Full Laravel SDK Guide:** [arsam.tech/docs/sdks/laravel](https://arsam.tech/docs/sdks/laravel)
> - **Complete M2M API Reference (`v1`):** [arsam.tech/docs/v1](https://arsam.tech/docs/v1)
> - **AI-Ready Spec (`llms.txt`):** [arsam.tech/docs/llms.txt](https://arsam.tech/docs/llms.txt)
> - **Changelog:** [CHANGELOG.md](CHANGELOG.md)

---

## Features

- **Laravel-Native HTTP Client** — built on `Illuminate\Support\Facades\Http`, so `Http::fake()` works seamlessly in your test suite with zero extra dependencies.
- **100% Strict Typing** — `declare(strict_types=1)` across every file, `final readonly` DTOs, and string-backed enums (`InquiryStatusEnum`).
- **Typed RFC 9457 Exceptions** — every HTTP error (`400`, `401`, `403`, `404`, `409`, `422`, `429`, `500+`) maps cleanly to a dedicated exception class with `status`, `problemType`, `errorCode`, `title`, `detail`, `instance`, and `fields`.
- **Safe Retry Policy (Zero Double-Billing Risk)** — auto-retries transient connection errors, `429`, and `5xx` **only** on `GET` requests and `POST` requests that include an `Idempotency-Key` header.
- **Multi-Business Support** — override the API key per business cleanly using `Arsam::withApiKey($businessKey)` without mutating the singleton client.
- **Full Pest 4 Feature & Architecture Test Suite** — verified with **100% code coverage** target and Laravel Pint formatting.

---

## Requirements

- PHP `^8.3`
- Laravel `^12.0` or `^13.0` (`illuminate/http` & `illuminate/support`)

---

## Installation

Install the package via Composer:

```bash
composer require arsam/laravel
```

The service provider (`Arsam\Laravel\ArsamServiceProvider`) and facade alias (`Arsam`) are registered automatically via Laravel Package Auto-Discovery.

Optionally publish the configuration file:

```bash
php artisan vendor:publish --tag=arsam-config
```

---

## Configuration

Add the following variables to your `.env` file:

```env
ARSAM_API_KEY=arsam_live_your_key_here
ARSAM_BASE_URL=https://api.arsam.tech
ARSAM_API_VERSION=v1
ARSAM_TIMEOUT=15
ARSAM_CONNECT_TIMEOUT=5
ARSAM_RETRY_TIMES=2
ARSAM_RETRY_SLEEP_MS=300
```

| Config Key | Env Variable | Default | Description |
| --- | --- | --- | --- |
| `arsam.api_key` | `ARSAM_API_KEY` | `''` | Default business M2M API key from the Arsam portal. |
| `arsam.base_url` | `ARSAM_BASE_URL` | `https://api.arsam.tech` | Base URL for the Arsam API. |
| `arsam.version` | `ARSAM_API_VERSION` | `v1` | API major version segment appended to every request. |
| `arsam.timeout` | `ARSAM_TIMEOUT` | `15` | Total HTTP request timeout in seconds. |
| `arsam.connect_timeout` | `ARSAM_CONNECT_TIMEOUT` | `5` | Connection timeout in seconds. |
| `arsam.retry.times` | `ARSAM_RETRY_TIMES` | `2` | Maximum retry attempts on safe requests (`GET` or `POST` with `Idempotency-Key`). Set `0` to disable. |
| `arsam.retry.sleep_ms` | `ARSAM_RETRY_SLEEP_MS` | `300` | Delay in milliseconds between retries. |

---

## Usage

### Using the Facade or Dependency Injection

```php
use Arsam\Laravel\ArsamClient;
use Arsam\Laravel\Facades\Arsam;

// Via Facade
$result = Arsam::identity()->shahkar(
    nationalId: '0012345678',
    mobile: '09123456789',
    trackId: 'order_1042',
    idempotencyKey: 'idemp_order_1042',
);

// Via Dependency Injection
public function verify(ArsamClient $arsam): bool
{
    return $arsam->identity()->shahkar('0012345678', '09123456789')->matched;
}
```

### Multi-Business Key Override

For applications managing multiple businesses with separate Arsam API keys:

```php
$result = Arsam::withApiKey($business->arsam_api_key)
    ->banking()
    ->iban('IR120170000000123456789012');
```

`withApiKey()` returns a **new immutable `ArsamClient` instance**, leaving the shared container singleton unchanged.

---

## Safe Retry & Idempotency

To protect your wallet balance against duplicate charges during network timeouts:

- **`GET` requests** (`info()`, `find()`): always eligible for automatic retry.
- **`POST` requests WITH `idempotencyKey`**: eligible for automatic retry because Arsam guarantees replay safety for identical `Idempotency-Key` values.
- **`POST` requests WITHOUT `idempotencyKey`**: **never** auto-retried; connection errors are thrown immediately so your application decides how to handle them.

Passing an empty or whitespace-only `$idempotencyKey` is treated as omitted (no header sent, no auto-retry).

---

## API Reference (All 14 `v1` Endpoints)

### System & Lookup

```php
// GET /v1/ (no API key required)
$info = Arsam::info();
// $info->name, $info->version

// GET /v1/inquiries/{public_id}
$record = Arsam::find('iv_shahkar_a1b2c3d4');
// $record->publicId, $record->status (InquiryStatusEnum), $record->billable, $record->feeAmountRials
```

### Identity (`Arsam::identity()`)

```php
// POST /v1/inquiries/shahkar
$shahkar = Arsam::identity()->shahkar(
    nationalId: '0012345678',
    mobile: '09123456789',
    trackId: 'track_1',
    idempotencyKey: 'idemp_1',
);
// $shahkar->matched, $shahkar->operator, $shahkar->trackingCode

// POST /v1/inquiries/kyc
$kyc = Arsam::identity()->kyc('0012345678', '1370-01-01');
// $kyc->firstName, $kyc->lastName, $kyc->fatherName, $kyc->gender, $kyc->alive

// POST /v1/inquiries/national-card
$card = Arsam::identity()->nationalCard('0012345678', '1370-01-01');

// POST /v1/inquiries/fida
$fida = Arsam::identity()->fida('123456789012', birthDate: '1992/04/10');
// $fida->fidaCode, $fida->nationality, $fida->documentStatus
```

### Banking (`Arsam::banking()`)

```php
// POST /v1/inquiries/card
$card = Arsam::banking()->card('6037991122334455');
// $card->bankName, $card->ownerName, $card->cardStatus

// POST /v1/inquiries/card-to-iban
$iban = Arsam::banking()->cardToIban('6037991122334455');
// $iban->iban, $iban->bankName, $iban->ownerName, $iban->depositNumber

// POST /v1/inquiries/iban
$ibanInfo = Arsam::banking()->iban('IR120170000000123456789012');

// POST /v1/inquiries/iban-owner
$match = Arsam::banking()->ibanOwner('IR120170000000123456789012', '0012345678');
// $match->matched

// POST /v1/inquiries/card-mobile-match
$cardMobile = Arsam::banking()->cardMobileMatch('6037991122334455', '09123456789');
// $cardMobile->matched
```

### Corporate / KYB (`Arsam::corporate()`)

```php
// POST /v1/inquiries/company-info
$company = Arsam::corporate()->companyInfo('10101234567');
// $company->companyName, $company->registrationNumber, $company->companyType, $company->companyStatus

// POST /v1/inquiries/company-signature
$sig = Arsam::corporate()->companySignature('10101234567');
// $sig->signatories (CompanySignatory[] — fullName, nationalId, position, hasSigningRight)
```

### Postal (`Arsam::postal()`)

```php
// POST /v1/inquiries/postal-code
$postal = Arsam::postal()->postalCode('1999999999');
// $postal->province, $postal->city, $postal->district, $postal->locality, $postal->address
```

---

## Error Handling (RFC 9457)

All error responses throw a typed subclass of `Arsam\Laravel\Exceptions\ArsamException`:

| HTTP Status | Exception Class |
| --- | --- |
| `400`, `422` | `ValidationException` |
| `401`, `403` | `AuthenticationException` |
| `404` | `NotFoundException` |
| `409` | `IdempotencyConflictException` |
| `429` | `RateLimitException` |
| `500+` | `ProviderUnavailableException` |
| Other | `ArsamException` |

```php
use Arsam\Laravel\Exceptions\AuthenticationException;
use Arsam\Laravel\Exceptions\RateLimitException;
use Arsam\Laravel\Exceptions\ValidationException;
use Arsam\Laravel\Facades\Arsam;

try {
    $result = Arsam::identity()->shahkar($nationalId, $mobile);
} catch (ValidationException $e) {
    // $e->errorCode, $e->detail, $e->fields
} catch (AuthenticationException $e) {
    // Invalid, revoked, or expired API key
} catch (RateLimitException $e) {
    // Back off and retry with an Idempotency-Key
}
```

---

## Testing Your Application

Because the SDK uses Laravel's native `Http` facade, you can fake Arsam responses directly in your Pest/PHPUnit tests:

```php
use Arsam\Laravel\Facades\Arsam;
use Illuminate\Support\Facades\Http;

it('verifies user mobile ownership', function () {
    Http::fake([
        'https://api.arsam.tech/v1/inquiries/shahkar' => Http::response([
            'public_id' => 'iv_shahkar_test',
            'request_type' => 'shahkar',
            'status' => 'completed',
            'billable' => true,
            'result' => ['matched' => true],
        ]),
    ]);

    expect(Arsam::identity()->shahkar('0012345678', '09123456789')->matched)->toBeTrue();
});
```

---

## Package Development & Quality Checks

```bash
composer test                                 # Run Pest feature & arch tests
XDEBUG_MODE=coverage vendor/bin/pest --coverage # Check real line coverage
composer pint:test                            # Verify Laravel Pint formatting
```

---

## Versioning Policy

SDK major versions align 1:1 with Arsam API major versions:

- `arsam/laravel` **`1.x`** → Arsam API **`/v1`**
- Future `arsam/laravel` **`2.x`** → Arsam API **`/v2`**

## Documentation & Support

- **Laravel SDK Docs:** [arsam.tech/docs/sdks/laravel](https://arsam.tech/docs/sdks/laravel)
- **API Reference (`v1`):** [arsam.tech/docs/v1](https://arsam.tech/docs/v1)
- **API Changelog:** [arsam.tech/docs/changelog](https://arsam.tech/docs/changelog)
- **Contributing:** [CONTRIBUTING.md](CONTRIBUTING.md)
- **Security Policy:** [SECURITY.md](SECURITY.md)
- **License:** [MIT](LICENSE)

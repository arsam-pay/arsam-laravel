# Contributing to `arsam/laravel`

Thank you for considering contributing to the official Arsam Laravel SDK!

## Local Setup

```bash
git clone https://github.com/arsam-pay/arsam-laravel.git
cd arsam-laravel
composer install
```

## Coding Standards

- All PHP files must include `declare(strict_types=1);`.
- DTOs and Resource classes must be `final readonly class`.
- Enums must be string-backed with uppercase case names.
- Never use debug helpers (`dd`, `dump`, `ray`, `var_dump`).
- Format code with **Laravel Pint** before opening a PR.

## Running Checks

```bash
composer pint:test                                # Verify formatting
composer test                                     # Run Pest tests & arch rules
XDEBUG_MODE=coverage vendor/bin/pest --coverage   # Verify line coverage
```

## Pull Requests

1. Fork the repository and create a branch from `main`.
2. Add or update Pest tests covering every change.
3. Ensure `composer pint:test` and `composer test` pass.
4. Open a clear pull request describing the change and motivation.

For API contract reference, visit [arsam.tech/docs/v1](https://arsam.tech/docs/v1).

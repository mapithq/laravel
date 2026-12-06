# Mapit — a zero-config living map of your Laravel app

[![Tests](https://github.com/abdullahdheir/mapit/actions/workflows/run-tests.yml/badge.svg)](https://github.com/abdullahdheir/mapit/actions?query=workflow%3Arun-tests+branch%3Amain)

Mapit statically analyzes your Laravel app and maps how it fits together:
UI element → route → controller → FormRequest → service → model → table, plus
events, jobs, policies and external calls. Every link carries evidence (file and
line). The result is a graph JSON and a self-contained interactive HTML viewer.

No config, no annotations, no changes to your code. Mapit never boots HTTP or
touches your database, and writes only to `storage/mapit/`.

> Status: early development — `mapit:scan` is a stub.

## Requirements

PHP 8.3+, Laravel 11, 12 or 13.

## Installation

```bash
composer require --dev abdullahdheir/mapit
```

## Usage

```bash
php artisan mapit:scan          # graph JSON + HTML viewer in storage/mapit/
php artisan mapit:scan --json   # JSON only
php artisan mapit:scan --open   # open the viewer when done
```

## Development

```bash
composer test      # Pest
composer format    # Pint
```

See [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) and [docs/decisions/](docs/decisions/).

## Changelog

See [CHANGELOG](CHANGELOG.md).

## License

The MIT License (MIT). See [License File](LICENSE.md).

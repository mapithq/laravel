# 0021. External APIs are grouped by host or service

- Status: Accepted
- Date: 2026-12-08
- Builds on: [ADR 0007](0007-controller-extractor.md)

## Decision

- An `external_api` node is a host written in the code, or a service. `config('services.x.…')`,
  a known SDK class and an S3 disk all become `external_api:service:x`, so the ways of reaching
  one service meet in one node. A config key outside `services.` keeps `config:<key>`.
- A service named only by a config key is `inferred`; an SDK class or an `s3` disk is `certain`.
- `config/services.php` and `config/filesystems.php` are parsed, not run. Key names and plain
  strings are used. `env()` calls and their defaults are never read, and the evidence for a
  services entry does not quote its source line.
- SDKs are a fixed list (Stripe, Twilio, AWS clients, Guzzle). Stripe static calls count only
  for request methods, so `Stripe::setApiKey()` and `Webhook::constructEvent()` do not.
- A client keeps its base URL through a variable, a property, or a method whose return type is
  the client.
- `used_by` is computed after linking, following `calls` edges back method by method.

## Not covered

`Http::macro()` clients, Cashier's billable model methods, `UploadedFile::store()` to a disk,
SDKs outside the list, a default disk set by `env()`, and clients returned through an interface-typed factory.

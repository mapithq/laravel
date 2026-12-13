# Security policy

## Supported versions

Only the latest release of `mapithq/mapit-laravel` receives security fixes.

## Reporting a vulnerability

Email **hello@mapithq.com** with the details. Please do not open a public issue
for a security problem.

Include what you found, the Mapit version, and steps to reproduce it. You will get
a reply. If the report is confirmed, the fix is released as a new
version and noted in the [CHANGELOG](CHANGELOG.md).

## What counts

Mapit is static analysis that runs on your machine: it reads your code and writes
only to `storage/mapit/`. It sends nothing over the network. Reports about the
generated viewer, the files Mapit writes, or reading outside the project folder are
all in scope.

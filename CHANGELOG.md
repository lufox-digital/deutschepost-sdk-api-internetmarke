# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## Unreleased

### Changed

- Require `netresearch/jsonmapper` 6.x.
- Allow `league/openapi-psr7-validator` 0.24 (development dependency).
- Name Lufox Digital GmbH as author and copyright holder.

### Fixed

- Remove the access token from the request held by a wrapped HTTP client exception in the `getPrevious()` chain of a `ServiceException`.
- Remove the access token from the HTTP client exception passed to the logger on transport errors.
- Redact `client_secret` and `password` in the token request held by exceptions, and keep both out of string stack traces.
- Keep the client secret and password out of string stack traces when the `ServiceFactory` constructor fails.

## 1.0.0

- Initial release

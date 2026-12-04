# Changelog

All notable changes to this project will be documented here.

This file follows [Keep a Changelog](https://keepachangelog.com/en/1.0.0/) and [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.4] - 2025-11-02

### Changed
- Maintenance release of the 1.x compatibility line for the earlier Engine and PHP constraints.

## [2.0.0] - 2026-12-04

### Changed
- Upgrade the starter to Engine 9, Engine-WS 2.0.3 and the current Console, Database and Events component lines.
- Require PHP 8.4.1, the minimum needed by Console 2.
- Use Engine 9 helper functions and bootstrap APIs without redefining framework helpers.
- Fix the worker count at one while broadcasts use process-local connection state.

### Security
- Reject cross-origin browser WebSocket handshakes by default and document exact-origin allowlisting.

### Tests
- Add configuration and Console startup checks plus a real loopback handshake, Origin rejection and frame-routing smoke test.
- Check MySQL SSL configuration under strict deprecation handling when `pdo_mysql` is available.

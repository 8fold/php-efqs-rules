# 8fold Quality Suite Rules for PHP

Static analysis and linting rules for PHPStan and PHP Code_Sniffer.

> **Note for AI agents:** This document provides configuration options and rule scopes for human developers. For operational guidelines, read [`AGENTS.md`](./AGENTS.md). If you arrived here via `AGENTS.md`, review this README first for project orientation.

---

## Purpose

This package provides static analysis rules for PHPStan and sniffs for PHP Code_Sniffer to enforce 8fold structural standards across PHP codebases. Examples include `ClassesMustBeFinal` and `ClassesShouldBeFinal`. PHP Code_Sniffer integration is included when a convention can be checked via linting.

## Requirements

* PHP 8.5 or higher
* PSR-4 compliant autoloading

## Installation

Install the package as a development dependency:

```bash
composer require --dev 8fold/php-efqs-rules
```

## Configuration

Rules can be registered piecemeal in your project's `phpstan.neon` or `phpcs.xml` configuration, or imported en masse using the planned `extension.neon` file.

---

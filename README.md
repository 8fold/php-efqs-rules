# 8fold Quality Suite Rules for PHP

Static analysis and linting rules for PHPStan and PHP Code_Sniffer.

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

## Composite operand grouping

`CompositeOperandsMustBeInParentheses` has a convention-local detector shared by PHPStan and PHPCS. The detector parses PHP expressions and checks the original tokens for parentheses around mixed logical operands and `instanceof` operands. It returns raw violations; neither analyzer needs the other's run or report.

The [PHPStan adapter](src/CompositeOperandsMustBeInParentheses/PHPStanRule.php) reports a violation message, source line, separate tip, and violation identifier. The [PHPCS adapter](src/CompositeOperandsMustBeInParentheses/PHPCSSniff.php) reports the combined message and tip, source line and column, and violation code. Each analyzer retains its own configuration.

This is a MUST convention, so its diagnostics cannot be suppressed. PHPStan reports them as non-ignorable. PHPCS has no per-sniff equivalent: `phpcs:ignore` and `phpcs:disable` comments suppress the sniff unless the run disables annotations, which applies to every sniff:

```xml
<arg name="ignore-annotations"/>
```

PHPCS rulesets can also exclude the sniff; that configuration remains the consumer's responsibility.

---

# 8fold Quality Suite Rules for PHP

Static analysis and linting rules for PHPStan and PHP Code_Sniffer.

---

## Purpose

This package provides static analysis rules for PHPStan and sniffs for PHP Code_Sniffer to enforce 8fold structural standards across PHP codebases. Examples include `ConcreteClassesMustBeFinal` and `ClassesShouldBeFinal`. PHP Code_Sniffer integration is included when a convention can be checked via linting. Canonical terms live in the [glossary](docs/glossary.md).

## Requirements

* PHP 8.5 or higher
* PSR-4 compliant autoloading
* [`8fold/php-efqs-contracts`](https://packagist.org/packages/8fold/php-efqs-contracts) — required (`composer.json`), not optional: conventions whose compliance marker is a PHP attribute (for example `AbstractClassesMustDeclareRationale`) need the attribute class to exist in the analyzed project, and the analyzer base classes are themselves decorated with it.

## Installation

Install the package as a development dependency:

```bash
composer require --dev 8fold/php-efqs-rules
```

## Configuration

Rules can be registered piecemeal in your project's `phpstan.neon` or `phpcs.xml` configuration, or imported en masse using the planned `extension.neon` file.

PHPStan:

```neon
rules:
    - Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses\PHPStanRule
    - Eightfold\EfqsRules\TernaryOperatorsMustNotBeInConditionals\PHPStanRule
```

PHPCS:

```xml
<config name="installed_paths" value="vendor/8fold/php-efqs-rules/phpcs"/>
<rule ref="EfqsPHPCS.Operators.LogicalOperandsMustBeInParentheses"/>
<rule ref="EfqsPHPCS.Operators.TernaryOperatorsMustNotBeInConditionals"/>
<rule ref="EfqsPHPCS.Operators.TernaryOperatorsMustNotBeNested"/>
```

A convention's intentionally noncompliant fixtures are excluded from that convention while compliant fixtures stay in scope as false-positive checks:

```neon
# phpstan.neon
parameters:
    excludePaths:
        - */tests/*/*Noncompliant.php
```

```xml
<!-- phpcs.xml, inside the rule element -->
<exclude-pattern>*/tests/*/*Noncompliant.php</exclude-pattern>
```

## 8fold Conventions

<!-- @conventions:eightfold -->
<!-- This table is generated from config.php; do not edit. -->

| Convention | Agent | Style | Static analysis |
| :--- | :--- | :--- | :--- |
| [Abstract Classes Must Declare Rationale](https://github.com/8fold/efqs-agents/blob/main/conventions/AbstractClassesMustDeclareRationale/instructions.md) ([details](#abstract-classes-must-declare-rationale)) | available | true | true |
| [Blank Line Must Follow Control Structure](https://github.com/8fold/efqs-agents/blob/main/conventions/BlankLineMustFollowControlStructure/instructions.md) | available | true | true |
| [Chained Conditions Must Be On Separate Lines](https://github.com/8fold/efqs-agents/blob/main/conventions/ChainedConditionsMustBeOnSeparateLines/instructions.md) | available | true | true |
| [Class Name Strings Must Use Class Constants](https://github.com/8fold/efqs-agents/blob/main/conventions/ClassNameStringsMustUseClassConstants/instructions.md) | available | true | true |
| [Concrete Classes Must Be Final](https://github.com/8fold/efqs-agents/blob/main/conventions/ConcreteClassesMustBeFinal/instructions.md) ([details](#concrete-classes-must-be-final)) | available | true | true |
| [Files Must Import Class Names](https://github.com/8fold/efqs-agents/blob/main/conventions/FilesMustImportClassNames/instructions.md) ([details](#files-must-import-class-names)) | available | true | true |
| [Files Must Not Group Imported Class Names](https://github.com/8fold/efqs-agents/blob/main/conventions/FilesMustNotGroupImportedClassNames/instructions.md) | available | true | true |
| [Logical Operands Must Be In Parentheses](https://github.com/8fold/efqs-agents/blob/main/conventions/LogicalOperandsMustBeInParentheses/instructions.md) ([details](#logical-operands-must-be-in-parentheses)) | available | true | true |
| [Loops Must Be Declared On One Line](https://github.com/8fold/efqs-agents/blob/main/conventions/LoopsMustBeDeclaredOnOneLine/instructions.md) | available | true | true |
| [Loops Must Iterate Named Expressions](https://github.com/8fold/efqs-agents/blob/main/conventions/LoopsMustIterateNamedExpressions/instructions.md) | available | true | true |
| [Loops Should Not Be Declared Inside Closures](https://github.com/8fold/efqs-agents/blob/main/conventions/LoopsShouldNotBeDeclaredInsideClosures/instructions.md) | available | true | true |
| [Loops Should Not Be Nested](https://github.com/8fold/efqs-agents/blob/main/conventions/LoopsShouldNotBeNested/instructions.md) | available | true | true |
| [Magic Methods Must Not Be Called Directly](https://github.com/8fold/efqs-agents/blob/main/conventions/MagicMethodsMustNotBeCalledDirectly/instructions.md) | available | true | true |
| [Namespace Operator Must Not Be Used](https://github.com/8fold/efqs-agents/blob/main/conventions/NamespaceOperatorMustNotBeUsed/instructions.md) | available | true | true |
| [Subclasses Must Declare Rationale](https://github.com/8fold/efqs-agents/blob/main/conventions/SubclassesMustDeclareRationale/instructions.md) ([details](#subclasses-must-declare-rationale)) | available | true | true |
| [Ternary Conditions Must Be In Parentheses](https://github.com/8fold/efqs-agents/blob/main/conventions/TernaryConditionsMustBeInParentheses/instructions.md) | available | true | true |
| [Ternary Operators Must Not Be In Conditionals](https://github.com/8fold/efqs-agents/blob/main/conventions/TernaryOperatorsMustNotBeInConditionals/instructions.md) ([details](#ternary-operators-must-not-be-in-conditionals)) | available | true | true |
| [Ternary Operators Must Not Be In Switch Or Match](https://github.com/8fold/efqs-agents/blob/main/conventions/TernaryOperatorsMustNotBeInSwitchOrMatch/instructions.md) | available | true | true |
| [Ternary Operators Must Not Be Nested](https://github.com/8fold/efqs-agents/blob/main/conventions/TernaryOperatorsMustNotBeNested/instructions.md) ([details](#ternary-operators-must-not-be-nested)) | available | true | true |

### PHPStan

The generated configuration (phpstan.neon, phpcs.xml) ships with these phpstan-strict-rules toggles and pinned PHPStan core parameters:

<!-- @conventions:phpstan-strict -->
<!-- This table is generated from config.php; do not edit. -->

| Toggle | State |
| :--- | :--- |
| `booleansInConditions` | adopted |
| `booleansInLoopConditions` | adopted |
| `closureUsesThis` | adopted |
| `disallowedBacktick` | adopted |
| `disallowedEmpty` | adopted |
| `disallowedImplicitArrayCreation` | adopted |
| `disallowedLooseComparison` | adopted |
| `disallowedShortTernary` | adopted |
| `dynamicCallOnStaticMethod` | adopted |
| `illegalConstructorMethodCall` | adopted |
| `matchingInheritedMethodNames` | adopted |
| `noVariableVariables` | pending |
| `numericOperandsInArithmeticOperators` | adopted |
| `overwriteVariablesWithLoop` | adopted |
| `requireParentConstructorCall` | adopted |
| `strictArrayFilter` | adopted |
| `strictFunctionCalls` | adopted |
| `switchConditionsMatchingType` | adopted |
| `uselessCast` | adopted |

<!-- @conventions:phpstan-core -->
<!-- This table is generated from config.php; do not edit. -->

| Parameter | State |
| :--- | :--- |
| `checkClassCaseSensitivity` | adopted |
| `checkInternalClassCaseSensitivity` | adopted |
| `checkMissingOverridePropertyAttribute` | adopted |
| `reportNonIntStringArrayKey` | adopted |
| `treatPhpDocTypesAsCertain` | pending |

The configuration also enables PHPStan's bleedingEdge ruleset — rules that become defaults in the next PHPStan major — with each feature toggle enumerated so it can be triaged individually:

<!-- @conventions:phpstan-toggles -->
<!-- This table is generated from config.php; do not edit. -->

| Toggle | State |
| :--- | :--- |
| `assignToByRefForeachExpr` | adopted |
| `backedEnumFromParameterType` | adopted |
| `checkDateIntervalConstructor` | adopted |
| `checkDynamicConstantNameValues` | pending |
| `checkExtensionsForComparisonOperators` | pending |
| `checkGenericIterableClasses` | pending |
| `checkImportedClassNameCase` | adopted |
| `checkNonStringableDynamicAccess` | adopted |
| `checkParameterCastableToNumberFunctions` | adopted |
| `checkPrintfParameterTypes` | adopted |
| `checkWholePhpVersionRange` | adopted |
| `closureSignaturesFromUsages` | adopted |
| `curlSetOptArrayTypes` | pending |
| `finiteTypesInHaystack` | adopted |
| `internalTag` | pending |
| `magicDirInInclude` | adopted |
| `newOnNonObject` | adopted |
| `newStaticInAbstractClassStaticMethod` | pending |
| `rawMessageInBaseline` | pending |
| `replaceCountMismatch` | adopted |
| `reportMethodPurityOverride` | adopted |
| `reportNestedTooWideType` | pending |
| `reportPreciseLineForUnusedFunctionParameter` | adopted |
| `reportTooWideBool` | pending |
| `reuseCollectedDataRuleErrors` | pending |
| `sortWithoutEffect` | adopted |
| `staticVariablesFromUsages` | pending |
| `stricterFunctionMap` | adopted |
| `switchConditionAlwaysFalse` | adopted |
| `unnecessaryNullCoalesce` | adopted |
| `unresolvedTemplateArguments` | adopted |
| `unusedLabel` | adopted |
| `unusedParameters` | adopted |
| `unusedVariable` | adopted |

### PHPCS

The `EfqsPHPCS` standard ships one sniff per convention, coded by category and convention (for example `EfqsPHPCS.Classes.SubclassesMustDeclareRationale`). After registering `installed_paths`, adopt the whole standard with `<rule ref="EfqsPHPCS"/>` or individual conventions by code; the whole-standard form also enables conventions 8fold itself leaves inactive, so piecemeal registration is the precise mirror of the active set.

### Spaze disallowed function calls

We also adopt all 5 sets of [Spaze disallowed function calls](https://github.com/spaze/phpstan-disallowed-calls) (the loose, insecure, non-timing-safe, dangerous, and execution call presets); the allow-list lives in `config.php`.

## Other available conventions

<!-- @conventions:available -->
<!-- This table is generated from config.php; do not edit. -->

| Convention | Agent | Style | Static analysis |
| :--- | :--- | :--- | :--- |
| Callables Must Declare Valid Type | internal | unavailable | available |
| [Classes Must Be Standalone](https://github.com/8fold/efqs-agents/blob/main/conventions/ClassesMustBeStandalone/instructions.md) ([details](#classes-must-be-standalone)) | available | available | available |
| [Classes Must Not Extend Other Classes](https://github.com/8fold/efqs-agents/blob/main/conventions/ClassesMustNotExtendOtherClasses/instructions.md) | available | unavailable | unavailable |
| [Classes Should Be Final](https://github.com/8fold/efqs-agents/blob/main/conventions/ClassesShouldBeFinal/instructions.md) ([details](#classes-should-be-final)) | available | available | available |
| [Classes Should Be Standalone](https://github.com/8fold/efqs-agents/blob/main/conventions/ClassesShouldBeStandalone/instructions.md) ([details](#classes-should-be-standalone)) | available | available | available |
| [Overridden Methods Must Declare Override](https://github.com/8fold/efqs-agents/blob/main/conventions/OverriddenMethodsMustDeclareOverride/instructions.md) | available | unavailable | available |

## Conventions under consideration

<!-- @conventions:consideration -->
<!-- This table is generated from config.php; do not edit. -->

| Convention | Agent | Style | Static analysis |
| :--- | :--- | :--- | :--- |
| Callables Must Declare Type | internal | unavailable | true |

## Implementation details

### Abstract classes MUST declare rationale

`AbstractClassesMustDeclareRationale` reports abstract classes that do not carry the `Eightfold\EfqsContracts\AbstractRationale` attribute. The attribute accepts one string rationale:

```php
use Eightfold\EfqsContracts\AbstractRationale;

#[AbstractRationale('Required by the framework.')]
abstract class User {}
```

This is a MUST convention. PHPStan reports diagnostics as non-ignorable. PHPCS has no per-sniff equivalent: `phpcs:ignore` and `phpcs:disable` comments suppress the sniff unless the run disables annotations, which applies to every sniff:

```xml
<arg name="ignore-annotations"/>
```

The analyzers resolve direct imports, aliases, and fully-qualified attribute names. The attribute is intentionally string-only; a consumer may define a string-backed enum or other structure without changing the convention.

### Concrete classes MUST be final

`ConcreteClassesMustBeFinal` reports named, concrete, non-final class declarations. Abstract classes and anonymous classes are exempt because abstract final is contradictory and anonymous classes cannot be declared final. Interfaces, traits, and enums are outside the convention by construction.

This is a MUST convention. PHPStan reports diagnostics as non-ignorable. PHPCS has no per-sniff equivalent: `phpcs:ignore` and `phpcs:disable` comments suppress the sniff unless the run disables annotations, which applies to every sniff:

```xml
<arg name="ignore-annotations"/>
```

PHPCS rulesets can also exclude the sniff; that configuration remains the consumer's responsibility.

### Classes MUST be standalone

`ClassesMustBeStandalone` reports concrete classes that are not final and concrete classes that extend another class. A class violating both requirements receives both diagnostics. Abstract classes, interfaces, traits, enums, anonymous classes, and attribute definitions (classes carrying PHP's built-in `#[\Attribute]` marker) are outside the convention.

This is a MUST convention and remains inactive until explicitly adopted in repository analysis. PHPStan reports diagnostics as non-ignorable. PHPCS has no per-sniff equivalent: suppression annotations remain under the consumer's control unless the run disables annotations.

### Classes SHOULD be final

`ClassesShouldBeFinal` reports the same named, concrete, non-final class declarations as `ConcreteClassesMustBeFinal`.

This is a SHOULD convention. PHPStan diagnostics are ignorable, and PHPCS reports warnings. If both variants are enabled, `ConcreteClassesMustBeFinal` is authoritative and `ClassesShouldBeFinal` stays silent.

### Classes SHOULD be standalone

`ClassesShouldBeStandalone` reports named, concrete, non-final classes that do not carry the `Eightfold\EfqsContracts\SubclassRationale` attribute. Abstract classes and classes carrying PHP's built-in `#[\Attribute]` marker are outside this convention; a concrete class is never an extension point. The rationale attribute is the compliance path; no additional attribute is required.

This is a SHOULD convention. PHPStan diagnostics are ignorable, and PHPCS reports warnings. If `ClassesMustBeStandalone` is enabled, this advisory variant stays silent; when `SubclassesMustDeclareRationale` is enabled, this advisory also stays silent on extending classes — the MUST convention owns that demand.

### Files MUST import class names

Qualified and fully qualified class names belong only in `use` declarations. Code bodies reference imported, unqualified names; docblocks and string literals are exempt. PHPStan checks the parser's qualified-name nodes, while PHPCS checks its qualified-name tokens, so the two analyzers independently preserve the same placement rule.

This is a MUST convention. PHPStan reports diagnostics as non-ignorable. PHPCS suppression comments remain effective unless the consumer disables annotations for the run:

```xml
<arg name="ignore-annotations"/>
```

### Logical operands MUST be in parentheses

`LogicalOperandsMustBeInParentheses` has a convention-local detector shared by PHPStan and PHPCS. The detector parses PHP expressions and checks the original tokens for parentheses around mixed logical operands and `instanceof` operands. It returns raw diagnostics; neither analyzer needs the other's run or report.

The [PHPStan adapter](src/LogicalOperandsMustBeInParentheses/PHPStanRule.php) reports a main message, source line, separate help, and diagnostic identifier. The [PHPCS adapter](src/LogicalOperandsMustBeInParentheses/PHPCSSniff.php) reports the combined message and tip, source line and column, and diagnostic code. Each analyzer retains its own configuration.

This is a MUST convention, so its diagnostics cannot be suppressed. PHPStan reports them as non-ignorable. PHPCS has no per-sniff equivalent: `phpcs:ignore` and `phpcs:disable` comments suppress the sniff unless the run disables annotations, which applies to every sniff:

```xml
<arg name="ignore-annotations"/>
```

PHPCS rulesets can also exclude the sniff; that configuration remains the consumer's responsibility.

### Subclasses MUST declare rationale

`SubclassesMustDeclareRationale` reports named, concrete classes that extend another class without the class-level `Eightfold\EfqsContracts\SubclassRationale` attribute. Abstract classes are outside the convention; anonymous classes are exempt because they have no declaration name to which the attribute can attach:

```php
use Eightfold\EfqsContracts\SubclassRationale;

#[SubclassRationale('Adds role-based permissions to User.')]
class AdminUser extends User {}
```

This is a MUST convention. PHPStan reports diagnostics as non-ignorable. PHPCS has no per-sniff equivalent: suppression annotations remain effective unless the consumer disables annotations for the run.

The analyzers resolve direct imports, aliases, and fully-qualified attribute names. The attribute is intentionally string-only; a consumer may define a string-backed enum or other structure without changing the convention.

### Ternary operators MUST NOT be in conditionals

`TernaryOperatorsMustNotBeInConditionals` keeps full and shorthand ternaries out of `if`, `elseif`, `while`, `do…while`, and `for` conditions. Ternaries nested inside ternary conditions are included; `switch` and `match` subjects are excluded. Extract the ternary result into a named variable before testing it.

### Ternary operators MUST NOT be nested

`TernaryOperatorsMustNotBeNested` prohibits full and shorthand ternaries nested in another ternary's condition, then branch, or else branch. Formatting does not change the result. Extract the inner result to a named variable, or use `match (true)` for visible multi-way selection.

This is a MUST convention. PHPStan reports diagnostics as non-ignorable. PHPCS suppression comments remain effective unless the consumer disables annotations for the run:

```xml
<arg name="ignore-annotations"/>
```

---

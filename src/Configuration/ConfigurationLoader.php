<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Configuration;

use Eightfold\EfqsContracts\Callables\Assertion;
use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsRules\Configuration\ConventionArtifacts;

use RuntimeException;

/**
 * The typed trust boundary for config.php: a bare `require` returns mixed,
 * which level-10 analysis rejects at every emitter call site. Loading through
 * here validates the section inventory at runtime and asserts the shape
 * statically, so bin/ scripts stay analyzable.
 *
 * @phpstan-type CentralConfig array{
 *     level: int,
 *     phpVersion: int,
 *     paths: list<string>,
 *     excludePaths: list<string>,
 *     bootstrapFiles: list<string>,
 *     ignoreErrors: list<array{identifier: string, path: string}>,
 *     efqs: array<string, bool>,
 *     phpstan: array{
 *         core: array<string, bool>,
 *         strict: array<string, bool>,
 *         bleedingEdge?: bool,
 *         featureToggles?: array<string, bool>
 *     },
 *     extensions: list<string>,
 *     disallowedCalls: array{
 *         presets: list<string>,
 *         allow: array<string, list<string>>
 *     },
 *     phpcs: array{files: list<string>, excludePatterns: list<string>}
 * }
 */
final class ConfigurationLoader
{
    /** @var list<string> */
    private const array REQUIRED_SECTIONS = [
        'level',
        'phpVersion',
        'paths',
        'excludePaths',
        'bootstrapFiles',
        'ignoreErrors',
        'efqs',
        'phpstan',
        'extensions',
        'disallowedCalls',
        'phpcs',
    ];

    /**
     * @return CentralConfig the verified central configuration
     */
    #[Query]
    public static function load(string $path): array
    {
        if (is_file($path) === false) {
            throw new RuntimeException('Central configuration not found: ' . $path);
        }

        $configuration = require $path;
        if (is_array($configuration) === false) {
            throw new RuntimeException('Central configuration must return an array: ' . $path);
        }

        foreach (self::REQUIRED_SECTIONS as $section) {
            if (array_key_exists($section, $configuration) === false) {
                throw new RuntimeException('Central configuration is missing the ' . $section . ' section.');
            }
        }

        self::validateEfqs($configuration['efqs'], dirname($path));

        /** @var CentralConfig $configuration */
        return $configuration;
    }

    /**
     * The registry is keyed by lowerCamel convention ID. The sole failure
     * condition: an active convention with zero artifacts (no PHPStanRule,
     * no PHPCSSniff, no agents manifest) references nothing — most often a
     * renamed or mistyped ID. Every inactive state is legal.
     *
     * @param mixed $efqs
     */
    #[Assertion]
    private static function validateEfqs(mixed $efqs, string $repositoryRoot): void
    {
        if (is_array($efqs) === false) {
            throw new RuntimeException('Central configuration efqs must be an array.');
        }

        foreach ($efqs as $id => $active) {
            if (
                is_string($id) === false
                || is_bool($active) === false
                || preg_match('/^[a-z][a-zA-Z0-9]*$/D', $id) !== 1
            ) {
                throw new RuntimeException(
                    'Central configuration efqs keys must be lowerCamel convention IDs'
                        . ' with bool values: ' . (string) $id,
                );
            }

            if ($active && self::hasNoArtifacts($id, $repositoryRoot)) {
                throw new RuntimeException(
                    'EFQS convention ' . $id . ' is active but has no artifacts:'
                        . ' no PHPStanRule, no PHPCSSniff, no agents manifest.',
                );
            }
        }
    }

    #[Query]
    private static function hasNoArtifacts(string $conventionId, string $repositoryRoot): bool
    {
        return class_exists(ConventionArtifacts::phpstanRuleClass($conventionId)) === false
            && class_exists(ConventionArtifacts::phpcsSniffClass($conventionId)) === false
            && is_file(ConventionArtifacts::manifestPath($repositoryRoot, $conventionId)) === false;
    }
}

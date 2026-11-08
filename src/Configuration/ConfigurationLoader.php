<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Configuration;

use RuntimeException;

/**
 * The typed trust boundary for analysis.php: a bare `require` returns mixed,
 * which level-10 analysis rejects at every emitter call site. Loading through
 * here validates the section inventory at runtime and asserts the shape
 * statically, so bin/ scripts stay analyzable.
 *
 * @phpstan-type AnalysisConfig array{
 *     level: int,
 *     phpVersion: int,
 *     paths: list<string>,
 *     excludePaths: list<string>,
 *     bootstrapFiles: list<string>,
 *     ignoreErrors: list<array{identifier: string, path: string}>,
 *     efqs: array<class-string, bool>,
 *     phpstan: array{
 *         core: array<string, bool>,
 *         strict: array<string, bool>
 *     },
 *     extensions: list<string>,
 *     disallowedCalls: array{
 *         presets: list<string>,
 *         allow: array<string, list<string>>
 *     },
 *     phpcs: array{files: list<string>}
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
     * @return AnalysisConfig the verified analysis configuration
     */
    public static function load(string $path): array
    {
        if (is_file($path) === false) {
            throw new RuntimeException('Analysis configuration not found: ' . $path);
        }

        $configuration = require $path;
        if (is_array($configuration) === false) {
            throw new RuntimeException('Analysis configuration must return an array: ' . $path);
        }

        foreach (self::REQUIRED_SECTIONS as $section) {
            if (array_key_exists($section, $configuration) === false) {
                throw new RuntimeException('Analysis configuration is missing the ' . $section . ' section.');
            }
        }

        self::validateEfqs($configuration['efqs']);

        /** @var AnalysisConfig $configuration */
        return $configuration;
    }

    /**
     * @param mixed $efqs
     */
    private static function validateEfqs(mixed $efqs): void
    {
        if (is_array($efqs) === false) {
            throw new RuntimeException('Analysis configuration efqs must be an array.');
        }

        /** @var array<string, array<string, bool>> $conventions */
        $conventions = [];
        foreach ($efqs as $key => $active) {
            if (
                is_string($key) === false
                || is_bool($active) === false
                || preg_match('/^(?<convention>.+)\\\\(?<analyzer>PHPStanRule|PHPCSSniff)$/D', $key, $matches) !== 1
            ) {
                throw new RuntimeException(
                    'Analysis configuration efqs key must end in \PHPStanRule or \PHPCSSniff: ' . (string) $key,
                );
            }

            $convention = $matches['convention'];
            $analyzer = $matches['analyzer'];
            $conventions[$convention][$analyzer] = $active;
        }

        foreach ($conventions as $convention => $analyzers) {
            if (
                isset($analyzers['PHPStanRule'], $analyzers['PHPCSSniff'])
                && $analyzers['PHPStanRule'] !== $analyzers['PHPCSSniff']
            ) {
                $segments = explode('\\', $convention);
                $name = $segments[count($segments) - 1] ?? $convention;
                throw new RuntimeException(
                    'EFQS convention ' . $name . ' has mismatched PHPStanRule and PHPCSSniff activation flags.',
                );
            }
        }
    }
}

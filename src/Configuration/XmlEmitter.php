<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Configuration;

use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsContracts\Callables\Factory;
use Eightfold\EfqsRules\Configuration\ConventionArtifacts;

use RuntimeException;

/**
 * Projects the PHPCS ruleset from config.php. The template carries the static
 * surface (arguments, PSR-12 base, installed paths, global exclusions); this
 * emitter fills three regions: the file list, global exclusions, and one rule
 * block per active convention whose PHPCSSniff class exists.
 *
 * @phpstan-type PhpcsConfig array{
 *     efqs: array<string, bool>,
 *     phpcs: array{files: list<string>, excludePatterns: list<string>},
 *     ...
 * }
 */
final class XmlEmitter
{
    /**
     * @param PhpcsConfig $configuration
     */
    #[Factory]
    public function render(array $configuration, string $templatePath): string
    {
        $template = file_get_contents($templatePath);
        if ($template === false) {
            throw new RuntimeException('Unable to read PHPCS template: ' . $templatePath);
        }

        return str_replace(
            ['<!-- @files -->', '<!-- @rules -->', '<!-- @exclusions -->'],
            [
                $this->renderFiles($configuration['phpcs']['files']),
                $this->renderRules($configuration['efqs'], $configuration['phpcs']['excludePatterns']),
                $this->renderExclusions($configuration['phpcs']['excludePatterns'], 4),
            ],
            $template,
        );
    }

    /**
     * @param list<string> $files
     */
    #[Query]
    private function renderFiles(array $files): string
    {
        $lines = [];
        foreach ($files as $file) {
            $lines[] = '    ' . '<file>' . $file . '</file>';
        }

        return implode("\n", $lines);
    }

    /**
     * @param array<string, bool> $efqs
     * @param list<string> $excludePatterns
     */
    #[Query]
    private function renderRules(array $efqs, array $excludePatterns): string
    {
        $blocks = [];
        foreach ($efqs as $conventionId => $active) {
            if ($active === false) {
                continue;
            }

            $sniffClass = ConventionArtifacts::phpcsSniffClass($conventionId);
            if (class_exists($sniffClass)) {
                $blocks[] = $this->renderRule($sniffClass, $excludePatterns);
            }
        }

        return implode("\n", $blocks);
    }

    /**
     * Renders the PHPCS rule identified by the efqs PHPCSSniff key.
     *
     * @param list<string> $excludePatterns
     */
    #[Query]
    private function renderRule(string $sniffClass, array $excludePatterns): string
    {
        $segments = explode('\\', $sniffClass);
        $convention = $segments[count($segments) - 2] ?? throw new RuntimeException(
            'Unexpected PHPCSSniff class: ' . $sniffClass,
        );

        $category = ConventionArtifacts::phpcsSniffCategory($sniffClass);

        $exclusions = $this->renderExclusions($excludePatterns, 8);
        if ($exclusions !== '') {
            $exclusions .= "\n";
        }

        return '    ' . '<rule ref="EfqsPHPCS.' . $category->value . '.' . $convention . '">' . "\n"
            . $exclusions
            . '    ' . '</rule>';
    }

    /**
     * @param list<string> $excludePatterns
     */
    #[Query]
    private function renderExclusions(array $excludePatterns, int $indent): string
    {
        $lines = [];
        foreach ($excludePatterns as $pattern) {
            $lines[] = str_repeat(' ', $indent) . '<exclude-pattern>' . $pattern . '</exclude-pattern>';
        }

        return implode("\n", $lines);
    }
}

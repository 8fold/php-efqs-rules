<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Configuration;

use Eightfold\EfqsRules\Configuration\ConventionArtifacts;


use Eightfold\EfqsRules\PHPCSSniffCategory;
use RuntimeException;

/**
 * Projects the PHPCS ruleset from analysis.php. The template carries the static
 * surface (arguments, PSR-12 base, installed paths, global exclusions); this
 * emitter fills two regions: the file list, and one rule block per active
 * convention whose PHPCSSniff class exists.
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
    public function render(array $configuration, string $templatePath): string
    {
        $template = file_get_contents($templatePath);
        if ($template === false) {
            throw new RuntimeException('Unable to read PHPCS template: ' . $templatePath);
        }

        return str_replace(
            ['<!-- @files -->', '<!-- @rules -->'],
            [
                $this->renderFiles($configuration['phpcs']['files']),
                $this->renderRules($configuration['efqs'], $configuration['phpcs']['excludePatterns']),
            ],
            $template,
        );
    }

    /**
     * @param list<string> $files
     */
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
    private function renderRule(string $sniffClass, array $excludePatterns): string
    {
        $segments = explode('\\', $sniffClass);
        $convention = $segments[count($segments) - 2] ?? throw new RuntimeException(
            'Unexpected PHPCSSniff class: ' . $sniffClass,
        );

        $category = PHPCSSniffCategory::tryFrom($this->categoryName($sniffClass));
        if ($category === null) {
            throw new RuntimeException('categoryName() must return a PHPCSSniffCategory value.');
        }

        $exclusions = '';
        foreach ($excludePatterns as $pattern) {
            $exclusions .= '        ' . '<exclude-pattern>' . $pattern . '</exclude-pattern>' . "\n";
        }

        return '    ' . '<rule ref="EfqsPHPCS.' . $category->value . '.' . $convention . '">' . "\n"
            . $exclusions
            . '    ' . '</rule>';
    }

    /**
     */
    private function categoryName(string $sniffClass): string
    {
        $callable = [$sniffClass, 'categoryName'];
        if (is_callable($callable) === false) {
            throw new RuntimeException($sniffClass . ' must define categoryName().');
        }

        $category = $callable();
        if (is_string($category) === false) {
            throw new RuntimeException($sniffClass . '::categoryName() must return a string.');
        }

        return $category;
    }
}

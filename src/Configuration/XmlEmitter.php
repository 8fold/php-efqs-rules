<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Configuration;

use Eightfold\EfqsRules\PHPCSSniffCategory;
use RuntimeException;

/**
 * Projects the PHPCS ruleset from analysis.php. The template carries the static
 * surface (arguments, PSR-12 base, installed paths, global exclusions); this
 * emitter fills two regions: the file list, and one rule block per active
 * token-level convention.
 *
 * Spike for #104: demonstrates the projection mechanism; not yet wired into
 * config:generate or config:check.
 *
 * @phpstan-type PhpcsConfig array{
 *     efqs: array<string, bool>,
 *     phpcs: array{files: list<string>},
 *     ...
 * }
 */
final class XmlEmitter
{
    private const string NONCOMPLIANT_EXCLUSION = '*/tests/*/Noncompliant.php';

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
                $this->renderRules($configuration['efqs']),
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
            $lines[] = "\t" . '<file>' . $file . '</file>';
        }

        return implode("\n", $lines);
    }

    /**
     * @param array<string, bool> $efqs
     */
    private function renderRules(array $efqs): string
    {
        $blocks = [];
        foreach ($efqs as $ruleClass => $active) {
            if ($active === false) {
                continue;
            }

            $block = $this->renderRule($ruleClass);
            if ($block === null) {
                continue;
            }

            $blocks[] = $block;
        }

        return implode("\n", $blocks);
    }

    /**
     * Derives the sniff code from the convention's PHPStan rule class. A
     * convention without a PHPCSSniff is type-aware; PHPCS sits out for it.
     */
    private function renderRule(string $ruleClass): ?string
    {
        $segments = explode('\\', $ruleClass);
        $convention = $segments[2] ?? throw new RuntimeException('Unexpected rule class: ' . $ruleClass);

        $sniffClass = implode('\\', array_slice($segments, 0, -1)) . '\\PHPCSSniff';
        if (class_exists($sniffClass) === false) {
            return null;
        }

        $category = PHPCSSniffCategory::tryFrom($this->categoryName($sniffClass));
        if ($category === null) {
            throw new RuntimeException('categoryName() must return a PHPCSSniffCategory value.');
        }

        return "\t" . '<rule ref="EfqsPHPCS.' . $category->value . '.' . $convention . '">' . "\n"
            . "\t\t" . '<exclude-pattern>' . self::NONCOMPLIANT_EXCLUSION . '</exclude-pattern>' . "\n"
            . "\t" . '</rule>';
    }

    /**
     * @param class-string $sniffClass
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

<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Configuration;

use RuntimeException;

/**
 * Projects the conventions catalog into the package READMEs as three tables —
 * Eightfold conventions, available conventions, and conventions under
 * consideration — a pure function of the efqs registry crossed with artifact
 * availability. The READMEs stay hand-written; this emitter owns only the
 * region between the conventions markers.
 *
 * @phpstan-type ReadmeConfig array{
 *     efqs: array<string, bool>,
 *     ...
 * }
 */
final class MarkdownEmitter
{
    private const string START_MARKER = '<!-- @conventions:start -->';

    private const string END_MARKER = '<!-- @conventions:end -->';

    /**
     * The generated region is identical for every README except the link
     * target base: efqs-agents links relatively, while php-efqs-rules ships
     * without the manifests and links to the efqs-agents repository.
     *
     * @var array<string, string>
     */
    public const array README_LINK_BASES = [
        'packages/efqs-agents/README.md' => 'conventions',
        'packages/php-efqs-rules/README.md' => 'https://github.com/8fold/efqs-agents/blob/main/conventions',
    ];

    /**
     * Splices a freshly rendered conventions region into the given README,
     * leaving all hand-written content outside the markers untouched.
     *
     * @param ReadmeConfig $configuration
     */
    public function render(
        array $configuration,
        string $readmePath,
        string $linkBase,
        string $repositoryRoot
    ): string {
        $readme = file_get_contents($readmePath);
        if ($readme === false) {
            throw new RuntimeException('Unable to read README: ' . $readmePath);
        }

        if (
            str_contains($readme, self::START_MARKER) === false
            || str_contains($readme, self::END_MARKER) === false
        ) {
            throw new RuntimeException('Conventions markers not found in: ' . $readmePath);
        }

        $region = $this->renderRegion($configuration['efqs'], $linkBase, $repositoryRoot);
        $pattern = '/' . preg_quote(self::START_MARKER, '/') . '.*' . preg_quote(self::END_MARKER, '/') . '/s';

        $updated = preg_replace_callback($pattern, fn (array $matches): string => $region, $readme);
        if ($updated === null) {
            throw new RuntimeException('Unable to render the conventions region into: ' . $readmePath);
        }

        return $updated;
    }

    /**
     * @param array<string, bool> $efqs
     */
    private function renderRegion(array $efqs, string $linkBase, string $repositoryRoot): string
    {
        $eightfold = [];
        $available = [];
        $consideration = [];

        foreach ($efqs as $conventionId => $active) {
            $ruleExists = class_exists(ConventionArtifacts::phpstanRuleClass($conventionId));
            $sniffExists = class_exists(ConventionArtifacts::phpcsSniffClass($conventionId));
            $published = is_file(ConventionArtifacts::manifestPath($repositoryRoot, $conventionId));
            $internal = $published === false
                && is_file(ConventionArtifacts::provingGroundPath($repositoryRoot, $conventionId));

            $row = $this->renderRow(
                $conventionId,
                $active,
                $ruleExists,
                $sniffExists,
                $published,
                $internal,
                $linkBase,
            );

            if ($active && $published) {
                $eightfold[] = $row;
                continue;
            }

            if ($active === false && ($published || $ruleExists || $sniffExists)) {
                $available[] = $row;
                continue;
            }

            $consideration[] = $row;
        }

        return self::START_MARKER . "\n"
            . '<!-- Generated from analysis.php; do not edit between these markers. -->' . "\n\n"
            . $this->renderTable('Eightfold conventions', $eightfold) . "\n\n"
            . $this->renderTable('Available conventions', $available) . "\n\n"
            . $this->renderTable('Conventions under consideration', $consideration) . "\n\n"
            . self::END_MARKER;
    }

    private function renderRow(
        string $conventionId,
        bool $active,
        bool $ruleExists,
        bool $sniffExists,
        bool $published,
        bool $internal,
        string $linkBase
    ): string {
        $name = ConventionArtifacts::niceName($conventionId);
        if ($published) {
            $name = '[' . $name . ']('
                . $linkBase . '/' . ucfirst($conventionId) . '/instructions.md)';
        }

        $agent = 'unavailable';
        if ($published) {
            $agent = 'available';
        } elseif ($internal) {
            $agent = 'internal';
        }

        return '| ' . $name
            . ' | ' . $agent
            . ' | ' . $this->availability($active, $sniffExists)
            . ' | ' . $this->availability($active, $ruleExists)
            . ' |';
    }

    private function availability(bool $active, bool $artifactExists): string
    {
        if ($artifactExists === false) {
            return 'unavailable';
        }

        if ($active) {
            return 'true';
        }

        return 'available';
    }

    /**
     * @param list<string> $rows
     */
    private function renderTable(string $heading, array $rows): string
    {
        $lines = [
            '## ' . $heading,
            '',
        ];

        if ($rows === []) {
            $lines[] = '_None yet._';

            return implode("\n", $lines);
        }

        $lines[] = '| Convention | Agent | Style | Static analysis |';
        $lines[] = '| :--- | :--- | :--- | :--- |';
        foreach ($rows as $row) {
            $lines[] = $row;
        }

        return implode("\n", $lines);
    }
}

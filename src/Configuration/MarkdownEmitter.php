<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Configuration;

use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsContracts\Callables\Factory;
use Eightfold\EfqsRules\Configuration\ConventionArtifacts;

use RuntimeException;

/**
 * Projects the efqs registry crossed with artifact availability into the
 * package READMEs' conventions tables, and the adopted third-party analyzer
 * state (strict-rules toggles, pinned core parameters) into the optional
 * adoption tables. The READMEs stay hand-written —
 * headings and surrounding copy included; this emitter owns only each marker
 * line's following block: the generated notice and the table (or "_None
 * yet._" line) up to the next blank line.
 *
 * @phpstan-type ReadmeConfig array{
 *     efqs: array<string, bool>,
 *     phpstan?: array{
 *         core: array<string, bool>,
 *         strict: array<string, bool>,
 *         bleedingEdge?: bool,
 *         featureToggles?: array<string, bool>
 *     },
 *     ...
 * }
 */
final class MarkdownEmitter
{
    private const string NOTICE = '<!-- This table is generated from config.php; do not edit. -->';

    /** RFC-2119 modals stay uppercase when a nice name becomes a heading. */
    private const array MODALS = ['must', 'should', 'shall', 'may'];

    /**
     * One marker comment per table; headings and copy around each marker are
     * hand-written in the READMEs.
     *
     * @var array<string, string>
     */
    private const array MARKERS = [
        'eightfold' => '<!-- @conventions:eightfold -->',
        'available' => '<!-- @conventions:available -->',
        'consideration' => '<!-- @conventions:consideration -->',
    ];

    /**
     * Optional adoption tables, filled only where the marker exists. Each maps
     * to a phpstan config section; allRules is plumbing (the master switch),
     * not a toggle, and never renders.
     *
     * @var array<string, array{marker: string, section: 'core'|'strict'|'featureToggles', label: string}>
     */
    private const array ADOPTION_TABLES = [
        'phpstan-strict' => [
            'marker' => '<!-- @conventions:phpstan-strict -->',
            'section' => 'strict',
            'label' => 'Toggle',
        ],
        'phpstan-core' => [
            'marker' => '<!-- @conventions:phpstan-core -->',
            'section' => 'core',
            'label' => 'Parameter',
        ],
        'phpstan-toggles' => [
            'marker' => '<!-- @conventions:phpstan-toggles -->',
            'section' => 'featureToggles',
            'label' => 'Toggle',
        ],
    ];

    /**
     * The tables are identical for every README except the link target base:
     * efqs-agents links relatively, while php-efqs-rules ships without the
     * manifests and links to the efqs-agents repository.
     *
     * @var array<string, string>
     */
    public const array README_LINK_BASES = [
        'packages/efqs-agents/README.md' => 'conventions',
        'packages/php-efqs-rules/README.md' => 'https://github.com/8fold/efqs-agents/blob/main/conventions',
    ];

    /**
     * Refreshes every conventions table in the given README, leaving all
     * hand-written content — headings included — untouched.
     *
     * @param ReadmeConfig $configuration
     */
    #[Factory]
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

        $detailsAnchors = $this->detailsAnchors($readme, array_keys($configuration['efqs']));
        $tables = $this->partition($configuration['efqs'], $linkBase, $repositoryRoot, $detailsAnchors);
        foreach (self::MARKERS as $key => $marker) {
            $readme = $this->splice($readme, $readmePath, $marker, $tables[$key]);
        }

        foreach (self::ADOPTION_TABLES as $table) {
            if (str_contains($readme, $table['marker']) === false) {
                continue;
            }

            $rows = $this->adoptionRows($configuration['phpstan'][$table['section']] ?? []);
            $readme = $this->splice(
                $readme,
                $readmePath,
                $table['marker'],
                $rows,
                '| ' . $table['label'] . ' | State |',
            );
        }

        return $readme;
    }

    /**
     * @param array<string, bool> $parameters
     * @return list<string>
     */
    #[Query]
    private function adoptionRows(array $parameters): array
    {
        $rows = [];
        ksort($parameters);
        foreach ($parameters as $name => $adopted) {
            if ($name === 'allRules') {
                continue;
            }

            $rows[] = '| `' . $name . '` | ' . (($adopted) ? 'adopted' : 'pending') . ' |';
        }

        return $rows;
    }

    /**
     * Maps each convention ID to the in-page anchor of its implementation
     * details section when the README carries the matching heading; a
     * convention without a details section renders no parenthetical.
     *
     * @param list<string> $conventionIds
     * @return array<string, string>
     */
    #[Query]
    private function detailsAnchors(string $readme, array $conventionIds): array
    {
        $anchors = [];
        foreach ($conventionIds as $conventionId) {
            $heading = self::detailsHeading($conventionId);
            if (preg_match('/^#{2,3} ' . preg_quote($heading, '/') . '$/m', $readme) === 1) {
                $anchors[$conventionId] = str_replace(' ', '-', strtolower($heading));
            }
        }

        return $anchors;
    }

    /**
     * The heading a convention's implementation details section carries:
     * the nice name sentence-cased, with RFC-2119 modals uppercased —
     * "LogicalOperandsMustBeInParentheses" becomes
     * "Logical operands MUST be in parentheses".
     */
    #[Query]
    private static function detailsHeading(string $conventionId): string
    {
        $cased = [];
        $afterModal = false;
        foreach (explode(' ', ConventionArtifacts::niceName($conventionId)) as $index => $word) {
            $lower = strtolower($word);
            $modal = in_array($lower, self::MODALS, true);
            if ($index === 0) {
                $cased[] = ucfirst($lower);
            } elseif ($modal || ($lower === 'not' && $afterModal)) {
                $cased[] = strtoupper($lower);
            } else {
                $cased[] = $lower;
            }

            $afterModal = $modal;
        }

        return implode(' ', $cased);
    }

    /**
     * @param array<string, bool> $efqs
     * @param array<string, string> $detailsAnchors
     * @return array<string, list<string>> table key => rendered row lines
     */
    #[Query]
    private function partition(
        array $efqs,
        string $linkBase,
        string $repositoryRoot,
        array $detailsAnchors = []
    ): array {
        $tables = [
            'eightfold' => [],
            'available' => [],
            'consideration' => [],
        ];

        // Tables group by state; within a table, rows sort by convention ID —
        // deterministic, and immune to declaration-order churn in config.php.
        ksort($efqs);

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
                $detailsAnchors[$conventionId] ?? null,
            );

            if ($active && $published) {
                $tables['eightfold'][] = $row;
                continue;
            }

            if ($active === false && ($published || $ruleExists || $sniffExists)) {
                $tables['available'][] = $row;
                continue;
            }

            $tables['consideration'][] = $row;
        }

        return $tables;
    }

    /**
     * Replaces the generated block after a marker: the notice line, one
     * blank line, the table rows, and the trailing blank line. Hand-written
     * copy anywhere else — including directly around the table — survives.
     *
     * @param list<string> $rows
     */
    #[Query]
    private function splice(
        string $readme,
        string $readmePath,
        string $marker,
        array $rows,
        string $header = '| Convention | Agent | Style | Static analysis |'
    ): string {
        $lines = explode("\n", $readme);
        $at = array_search($marker, $lines, true);
        if ($at === false) {
            throw new RuntimeException('Conventions marker ' . $marker . ' not found in: ' . $readmePath);
        }

        $end = $at + 1;
        if (($lines[$end] ?? null) === self::NOTICE) {
            $end++;
        }

        if (($lines[$end] ?? null) === '') {
            $end++;
        }

        while (isset($lines[$end]) && ($lines[$end] === '_None yet._' || str_starts_with($lines[$end], '|'))) {
            $end++;
        }

        if (($lines[$end] ?? null) === '') {
            $end++;
        }

        array_splice($lines, $at + 1, $end - $at - 1, $this->block($rows, $header));

        return implode("\n", $lines);
    }

    /**
     * @param list<string> $rows
     * @return list<string>
     */
    #[Query]
    private function block(array $rows, string $header): array
    {
        $lines = [
            self::NOTICE,
            '',
        ];

        if ($rows === []) {
            $lines[] = '_None yet._';
            $lines[] = '';

            return $lines;
        }

        $columnCount = substr_count($header, '|') - 1;
        $lines[] = $header;
        $lines[] = implode(' ', array_fill(0, $columnCount, '| :---')) . ' |';
        foreach ($rows as $row) {
            $lines[] = $row;
        }

        $lines[] = '';

        return $lines;
    }

    #[Query]
    private function renderRow(
        string $conventionId,
        bool $active,
        bool $ruleExists,
        bool $sniffExists,
        bool $published,
        bool $internal,
        string $linkBase,
        ?string $detailsAnchor = null
    ): string {
        $name = ConventionArtifacts::niceName($conventionId);
        if ($published) {
            $name = '[' . $name . ']('
                . $linkBase . '/' . ucfirst($conventionId) . '/instructions.md)';
        }

        if ($detailsAnchor !== null) {
            $name .= ' ([details](#' . $detailsAnchor . '))';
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

    #[Query]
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
}

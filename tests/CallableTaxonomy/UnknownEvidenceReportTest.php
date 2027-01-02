<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\CallableTaxonomy;

use Eightfold\EfqsContracts\Callables\Method;
use Eightfold\EfqsContracts\SubclassRationale;
use Eightfold\EfqsRules\CallableTaxonomy\EvidenceState;
use Eightfold\EfqsRules\CallableTaxonomy\ReflectedConstraint;
use Eightfold\EfqsRules\CallableTaxonomy\TaxonomyConstraints;
use Eightfold\EfqsRules\CallableTaxonomy\VoterRegistry;
use Eightfold\EfqsRules\Tests\CallableTaxonomy\VoterTestCase;
use PhpParser\Node\Attribute;
use PhpParser\Node\AttributeGroup;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Function_;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\ParserFactory;
use PhpParser\PrettyPrinter\Standard;
use PHPStan\Analyser\Scope;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use ReflectionClass;
use RuntimeException;

/**
 * @phpstan-type EvidenceRecord array{constraint: string, pattern: string, state: EvidenceState, evidence: string}
 * @phpstan-type ConstraintSummary array<string, array{patterns: array<string, int>, reasons: array<string, int>}>
 */
#[SubclassRationale('PHPUnit test harness requires extending the voter test case base.')]
final class UnknownEvidenceReportTest extends VoterTestCase
{
    private const string TAXONOMY_NAMESPACE = 'Eightfold\EfqsContracts\Callables\\';

    #[Test]
    #[Group('callable-evidence-report')]
    public function report_unknown_evidence_without_a_threshold(): void
    {
        $report = $this->report();
        $encoded = json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        if ($encoded === false) {
            throw new RuntimeException('Unable to encode the callable evidence report.');
        }

        self::assertGreaterThan(0, $report['callables']);
        self::assertGreaterThan(0, $report['votes']);
        self::assertNotFalse(file_put_contents(self::reportPath(), $encoded . PHP_EOL));
    }

    /** @return array{files: int, callables: int, votes: int, unknown: int, constraints: ConstraintSummary} */
    private function report(): array
    {
        $root = dirname(__DIR__);
        $paths = glob($root . '/*/*Compliant.php');
        if ($paths === false) {
            throw new RuntimeException('Unable to enumerate compliant callable fixtures.');
        }

        sort($paths);
        $evidence = array_map(fn (string $path): array => $this->fileEvidence($path), $paths);
        $votes = array_merge(...array_map(
            static fn (array $entry): array => $entry['votes'],
            $evidence,
        ));
        $unknown = $this->unknownVotes($votes);

        return [
            'files' => count($paths),
            'callables' => array_sum(array_map(
                static fn (array $entry): int => $entry['callables'],
                $evidence,
            )),
            'votes' => count($votes),
            'unknown' => count($unknown),
            'constraints' => $this->constraintSummary($unknown),
        ];
    }

    /** @return array{callables: int, votes: list<EvidenceRecord>} */
    private function fileEvidence(string $path): array
    {
        $source = file_get_contents($path);
        if ($source === false) {
            throw new RuntimeException('Unable to read fixture: ' . $path);
        }

        $parser = (new ParserFactory())->createForNewestSupportedVersion();
        $nodes = $parser->parse($source) ?? [];
        $traverser = new NodeTraverser();
        $traverser->addVisitor(new NameResolver());
        $nodes = $traverser->traverse($nodes);
        $finder = new NodeFinder();
        $callables = array_merge(
            $finder->findInstanceOf($nodes, Function_::class),
            $finder->findInstanceOf($nodes, ClassMethod::class),
        );
        $votes = array_merge(...array_map(
            fn (FunctionLike $callable): array => $this->callableEvidence($callable),
            $callables,
        ));

        return ['callables' => count($callables), 'votes' => $votes];
    }

    /** @return list<EvidenceRecord> */
    private function callableEvidence(FunctionLike $callable): array
    {
        $attributes = array_merge(...array_map(
            static fn (AttributeGroup $group): array => $group->attrs,
            $callable->getAttrGroups(),
        ));
        $taxonomy = array_filter(
            $attributes,
            fn (Attribute $attribute): bool => $this->isTaxonomy($attribute),
        );
        $pattern = $this->pattern($callable);

        return array_merge(...array_map(
            fn (Attribute $attribute): array => $this->attributeEvidence($attribute, $callable, $pattern),
            $taxonomy,
        ));
    }

    /** @return list<EvidenceRecord> */
    private function attributeEvidence(Attribute $attribute, FunctionLike $callable, string $pattern): array
    {
        $scope = $this->scope();
        $attributeClass = $scope->resolveName($attribute->name);
        $constraints = (new TaxonomyConstraints())->forAttribute($attributeClass);
        $voters = new VoterRegistry();

        return array_map(
            fn (ReflectedConstraint $constraint): array => $this->voteEvidence(
                $voters,
                $constraint,
                $callable,
                $scope,
                $pattern,
            ),
            $constraints,
        );
    }

    /** @return EvidenceRecord */
    private function voteEvidence(
        VoterRegistry $voters,
        ReflectedConstraint $constraint,
        FunctionLike $callable,
        Scope $scope,
        string $pattern,
    ): array {
        $vote = $voters->voterFor($constraint)->vote($callable, $scope, $constraint);

        return [
            'constraint' => $constraint->shortName(),
            'pattern' => $pattern,
            'state' => $vote->state,
            'evidence' => $vote->evidence,
        ];
    }

    private function isTaxonomy(Attribute $attribute): bool
    {
        $name = $this->scope()->resolveName($attribute->name);
        if (class_exists($name) === false) {
            return false;
        }

        if (
            str_starts_with($name, self::TAXONOMY_NAMESPACE)
            && str_contains(substr($name, strlen(self::TAXONOMY_NAMESPACE)), '\\') === false
        ) {
            return true;
        }

        return (new ReflectionClass($name))->isSubclassOf(Method::class);
    }

    private function pattern(FunctionLike $callable): string
    {
        $kind = ($callable instanceof Function_) ? 'function' : 'method';
        $returnType = $callable->getReturnType();
        $return = ($returnType === null) ? 'undeclared' : (new Standard())->prettyPrint([$returnType]);

        return $kind . ':' . $return;
    }

    /**
     * @param list<EvidenceRecord> $votes
     * @return list<EvidenceRecord>
     */
    private function unknownVotes(array $votes): array
    {
        return array_values(array_filter(
            $votes,
            static fn (array $vote): bool => $vote['state'] === EvidenceState::Unknown,
        ));
    }

    /**
     * @param list<EvidenceRecord> $unknown
     * @return ConstraintSummary
     */
    private function constraintSummary(array $unknown): array
    {
        $summary = [];
        foreach ($unknown as $vote) {
            $name = $vote['constraint'];
            $summary[$name] ??= ['patterns' => [], 'reasons' => []];
            $summary[$name]['patterns'][$vote['pattern']] = ($summary[$name]['patterns'][$vote['pattern']] ?? 0) + 1;
            $summary[$name]['reasons'][$vote['evidence']] = ($summary[$name]['reasons'][$vote['evidence']] ?? 0) + 1;
        }

        ksort($summary);
        foreach (array_keys($summary) as $name) {
            ksort($summary[$name]['patterns']);
            ksort($summary[$name]['reasons']);
        }

        return $summary;
    }

    public static function reportPath(): string
    {
        return sys_get_temp_dir() . '/efqs-callable-unknown-evidence.json';
    }
}

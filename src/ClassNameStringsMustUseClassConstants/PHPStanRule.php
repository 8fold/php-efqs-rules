<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\ClassNameStringsMustUseClassConstants;

use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsContracts\Callables\MagicConstruct;
use Eightfold\EfqsRules\ClassNameStringsMustUseClassConstants\Message;

use Eightfold\EfqsRules\PHPStanRuleMust;
use PhpParser\Node;
use PhpParser\Node\Scalar\String_;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use PHPStan\Reflection\ReflectionProvider;
use stdClass;
use Eightfold\EfqsContracts\SubclassRationale;

/**
 * @extends PHPStanRuleMust<FileNode>
 */
#[SubclassRationale('Extends the shared analyzer base that owns diagnostic emission.')]
final class PHPStanRule extends PHPStanRuleMust
{
    private static ?ReflectionProvider $reflectionProvider = null;

    #[MagicConstruct]
    public function __construct(ReflectionProvider $reflectionProvider)
    {
        self::$reflectionProvider = $reflectionProvider;
    }

    /** @return class-string<FileNode> */
    #[Query]
    protected static function nodeType(): string
    {
        return FileNode::class;
    }

    /**
     * @param FileNode $node
     * @return list<stdClass>
     */
    #[Query]
    protected static function detect(Node $node, Scope $scope): array
    {
        $diagnostics = [];

        foreach ($node->getNodes() as $rootNode) {
            // phpcs:ignore EfqsPHPCS.ControlStructures.LoopsShouldNotBeNested.Diagnostic -- AST: outer walks file roots, inner walks their string nodes. @phpstan-ignore efqs.loopsShouldNotBeNested (AST: outer walks file roots, inner walks their string nodes.)
            foreach (self::strings($rootNode) as $string) {
                $className = $string->value;
                $resolvedName = ltrim($className, '\\');

                if (
                    self::isClassNameShape($className) === false
                    || self::$reflectionProvider === null
                    || self::$reflectionProvider->hasClass($resolvedName) === false
                ) {
                    continue;
                }

                $diagnostic = new stdClass();
                $diagnostic->line = $string->getStartLine();
                $diagnostic->className = $className;
                $diagnostics[] = $diagnostic;
            }
        }

        return $diagnostics;
    }

    #[Query]
    protected static function main(stdClass $diagnostic): string
    {
        return Message::main($diagnostic);
    }

    #[Query]
    protected static function help(stdClass $diagnostic): string
    {
        return Message::help($diagnostic);
    }

    /** @return list<String_> */
    #[Query]
    private static function strings(Node $node): array
    {
        $strings = [];
        $queue = [$node];

        while ($queue !== []) {
            $current = array_pop($queue);
            if ($current instanceof String_) {
                $strings[] = $current;
                continue;
            }

            // phpcs:ignore EfqsPHPCS.ControlStructures.LoopsShouldNotBeNested.Diagnostic -- AST: walk each node's child fields. @phpstan-ignore efqs.loopsShouldNotBeNested (AST: walk each node's child fields.)
            foreach ($current->getSubNodeNames() as $name) {
                $child = $current->{$name};
                if ($child instanceof Node) {
                    $queue[] = $child;
                    continue;
                }

                if (is_array($child)) {
                    // phpcs:ignore EfqsPHPCS.ControlStructures.LoopsShouldNotBeNested.Diagnostic -- AST: walk child node lists. @phpstan-ignore efqs.loopsShouldNotBeNested (AST: walk child node lists.)
                    foreach ($child as $item) {
                        if ($item instanceof Node) {
                            $queue[] = $item;
                        }
                    }
                }
            }
        }

        return $strings;
    }

    #[Query]
    private static function isClassNameShape(string $value): bool
    {
        $candidate = ltrim($value, '\\');
        if (
            $candidate === ''
            || (
                str_contains($candidate, '\\') === false
                && str_starts_with($value, '\\') === false
            )
        ) {
            return false;
        }

        return preg_match('/^[A-Za-z_][A-Za-z0-9_]*(?:\\\\[A-Za-z_][A-Za-z0-9_]*)*$/', $candidate) === 1;
    }
}

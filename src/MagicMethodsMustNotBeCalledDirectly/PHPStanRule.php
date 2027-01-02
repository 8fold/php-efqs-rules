<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\MagicMethodsMustNotBeCalledDirectly;

use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsRules\MagicMethodsMustNotBeCalledDirectly\MagicMethods;
use Eightfold\EfqsRules\MagicMethodsMustNotBeCalledDirectly\Message;

use Eightfold\EfqsRules\PHPStanRuleMust;
use LogicException;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\NodeFinder;
use PhpParser\ParserFactory;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use RuntimeException;
use stdClass;
use Eightfold\EfqsContracts\SubclassRationale;

/**
 * @extends PHPStanRuleMust<FileNode>
 */
#[SubclassRationale('Extends the shared analyzer base that owns diagnostic emission.')]
final class PHPStanRule extends PHPStanRuleMust
{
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
        $source = file_get_contents($scope->getFile());
        if ($source === false) {
            throw new RuntimeException('Unable to read PHP source: ' . $scope->getFile());
        }

        $parser = (new ParserFactory())->createForNewestSupportedVersion();
        $nodes = $parser->parse($source) ?? [];
        $calls = (new NodeFinder())->find(
            $nodes,
            static fn (Node $candidate): bool => (
                ($candidate instanceof MethodCall)
                || ($candidate instanceof NullsafeMethodCall)
                || ($candidate instanceof StaticCall)
            ),
        );

        $diagnostics = [];
        foreach ($calls as $call) {
            if (
                (
                    ($call instanceof MethodCall) === false
                    && ($call instanceof NullsafeMethodCall) === false
                    && ($call instanceof StaticCall) === false
                )
            ) {
                continue;
            }

            if (
                (
                    (($call instanceof StaticCall) && self::isParentCall($call))
                    || (($call->name instanceof Identifier) === false)
                )
            ) {
                continue;
            }

            /** @var Identifier $name */
            $name = $call->name;
            $method = $name->toString();
            if (MagicMethods::fromMethodName($method) === MagicMethods::UnknownMagicMethod) {
                continue;
            }

            $diagnostic = new stdClass();
            $diagnostic->line = $name->getStartLine();
            $diagnostic->method = $method;
            $diagnostic->offset = $name->getStartFilePos();
            $diagnostics[] = $diagnostic;
        }

        usort(
            $diagnostics,
            static fn (stdClass $left, stdClass $right): int => $left->offset <=> $right->offset,
        );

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

    #[Query]
    private static function isParentCall(StaticCall $call): bool
    {
        return (
            ($call->class instanceof Name)
            && (strtolower($call->class->toString()) === 'parent')
        );
    }
}

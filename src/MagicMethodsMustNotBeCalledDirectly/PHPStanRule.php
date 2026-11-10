<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\MagicMethodsMustNotBeCalledDirectly;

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

/**
 * @extends PHPStanRuleMust<FileNode>
 */
final class PHPStanRule extends PHPStanRuleMust
{
    /** @var array<string, true> */
    private const array MAGIC_METHODS = [
        '__construct' => true,
        '__destruct' => true,
        '__call' => true,
        '__callstatic' => true,
        '__get' => true,
        '__set' => true,
        '__isset' => true,
        '__unset' => true,
        '__sleep' => true,
        '__wakeup' => true,
        '__serialize' => true,
        '__unserialize' => true,
        '__tostring' => true,
        '__invoke' => true,
        '__set_state' => true,
        '__clone' => true,
        '__debuginfo' => true,
    ];

    /** @return class-string<FileNode> */
    protected static function nodeType(): string
    {
        return FileNode::class;
    }

    /**
     * @param FileNode $node
     * @return list<stdClass>
     */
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
            if (isset(self::MAGIC_METHODS[strtolower($method)]) === false) {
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

    protected static function main(stdClass $diagnostic): string
    {
        return Message::main($diagnostic);
    }

    protected static function help(stdClass $diagnostic): string
    {
        return Message::help($diagnostic);
    }

    private static function isParentCall(StaticCall $call): bool
    {
        return (
            ($call->class instanceof Name)
            && (strtolower($call->class->toString()) === 'parent')
        );
    }
}

<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\BlankLineMustPrecedeControlStructure;

use Eightfold\EfqsContracts\SubclassRationale;
use Eightfold\EfqsRules\BlankLineMustPrecedeControlStructure\Message;
use Eightfold\EfqsRules\PHPStanRuleMust;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use RuntimeException;
use stdClass;

/**
 * @extends PHPStanRuleMust<FileNode>
 */
#[SubclassRationale('Extends the shared MUST analyzer base that owns diagnostic emission.')]
final class PHPStanRule extends PHPStanRuleMust
{
    /** @return class-string<FileNode> */
    protected static function nodeType(): string
    {
        return FileNode::class;
    }

    /** @return list<stdClass> */
    protected static function detect(Node $node, Scope $scope): array
    {
        $source = file_get_contents($scope->getFile());
        if ($source === false) {
            throw new RuntimeException('Unable to read PHP source: ' . $scope->getFile());
        }

        $tokens = token_get_all($source);
        $lines = preg_split('/\R/', $source);
        if ($lines === false) {
            throw new RuntimeException('Unable to split PHP source into lines.');
        }

        $diagnostics = [];
        $offset = 0;
        $entries = [];

        foreach ($tokens as $token) {
            if (is_string($token)) {
                $content = $token;
                $code = $token;
                $line = substr_count(substr($source, 0, $offset), "\n") + 1;
            } else {
                [$code, $content, $line] = $token;
            }
            $entries[] = [
                'code' => $code,
                'content' => $content,
                'line' => $line,
                'offset' => $offset,
            ];
            $offset += strlen($content);
        }

        foreach ($entries as $position => $token) {
            $code = $token['code'];
            $structure = self::structureName($code);
            if ($structure === null || self::isDoWhileTail($entries, $position)) {
                continue;
            }

            $previous = self::previousMeaningful($entries, $position - 1);
            if (
                $previous === null
                || !in_array($entries[$previous]['code'], [';', '}'], true)
            ) {
                continue;
            }

            $startLine = self::attachedStartLine($entries, $position);
            if (($lines[$startLine - 2] ?? '') !== '') {
                $diagnostic = new stdClass();
                $diagnostic->line = $token['line'];
                $diagnostic->offset = $token['offset'];
                $diagnostic->structure = $structure;
                $diagnostics[] = $diagnostic;
            }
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

    private static function structureName(int|string $code): ?string
    {
        return match ($code) {
            T_IF => 'if',
            T_FOREACH => 'foreach',
            T_FOR => 'for',
            T_WHILE => 'while',
            T_DO => 'do',
            T_SWITCH => 'switch',
            T_TRY => 'try',
            default => null,
        };
    }

    /** @param list<array{code: int|string, content: string, line: int, offset: int}> $tokens */
    private static function isDoWhileTail(array $tokens, int $position): bool
    {
        if (($tokens[$position]['code'] ?? null) !== T_WHILE) {
            return false;
        }
        for ($cursor = $position - 1; $cursor >= 0; --$cursor) {
            if (in_array($tokens[$cursor]['code'], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }
            if ($tokens[$cursor]['code'] !== '}') {
                return false;
            }
            $depth = 1;
            // phpcs:ignore EfqsPHPCS.ControlStructures.LoopsShouldNotBeNested.Diagnostic -- Scan backward through nested braces. @phpstan-ignore efqs.loopsShouldNotBeNested
            for (--$cursor; $cursor >= 0; --$cursor) {
                if ($tokens[$cursor]['code'] === '}') {
                    ++$depth;
                } elseif ($tokens[$cursor]['code'] === '{') {
                    --$depth;
                    if ($depth === 0) {
                        // phpcs:ignore EfqsPHPCS.ControlStructures.LoopsShouldNotBeNested.Diagnostic -- Scan backward to the do keyword. @phpstan-ignore efqs.loopsShouldNotBeNested
                        for (--$cursor; $cursor >= 0; --$cursor) {
                            if (in_array($tokens[$cursor]['code'], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                                continue;
                            }
                            return $tokens[$cursor]['code'] === T_DO;
                        }
                    }
                }
            }
            return false;
        }
        return false;
    }

    /** @param list<array{code: int|string, content: string, line: int, offset: int}> $tokens */
    private static function attachedStartLine(array $tokens, int $position): int
    {
        $line = $tokens[$position]['line'];
        for ($cursor = $position - 1; $cursor >= 0; --$cursor) {
            $code = $tokens[$cursor]['code'];
            if ($code === T_COMMENT || $code === T_DOC_COMMENT) {
                $line = $tokens[$cursor]['line'];
                continue;
            }
            if ($code === T_WHITESPACE) {
                if (substr_count($tokens[$cursor]['content'], "\n") > 1) {
                    break;
                }
                continue;
            }
            break;
        }
        return $line;
    }

    /** @param list<array{code: int|string, content: string, line: int, offset: int}> $tokens */
    private static function previousMeaningful(array $tokens, int $position): ?int
    {
        for (; $position >= 0; --$position) {
            if (in_array($tokens[$position]['code'], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }
            return $position;
        }
        return null;
    }
}

<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\FilesMustImportClassNames;

use PhpParser\Node\Name\FullyQualified;
use PhpParser\NodeFinder;
use PhpParser\ParserFactory;
use StdClass;

final class Detector
{
    /**
     * Docblocks are not nodes and use declarations are not FullyQualified
     * nodes, so both stay compliant without filtering.
     *
     * @return list<StdClass>
     */
    public static function detect(string $source): array
    {
        $parser = (new ParserFactory())->createForNewestSupportedVersion();
        $nodes = $parser->parse($source) ?? [];

        $diagnostics = [];
        foreach ((new NodeFinder())->findInstanceOf($nodes, FullyQualified::class) as $node) {
            $offset = $node->getStartFilePos();
            $newline = strrpos(substr($source, 0, $offset), "\n");
            $diagnostic = new StdClass();
            $diagnostic->offset = $offset;
            $diagnostic->line = $node->getStartLine();
            $diagnostic->column = $newline === false ? $offset + 1 : $offset - $newline;
            $diagnostic->operand = $node->toCodeString();
            $diagnostics[] = $diagnostic;
        }

        usort($diagnostics, self::byOffset(...));

        return $diagnostics;
    }

    private static function byOffset(StdClass $a, StdClass $b): int
    {
        $left = property_exists($a, 'offset') && is_int($a->offset) ? $a->offset : 0;
        $right = property_exists($b, 'offset') && is_int($b->offset) ? $b->offset : 0;

        return $left <=> $right;
    }
}

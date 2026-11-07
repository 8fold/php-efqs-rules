<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\FilesMustNotGroupImportedClassNames;

use PhpParser\Node\Stmt\GroupUse;
use PhpParser\NodeFinder;
use PhpParser\ParserFactory;
use stdClass;

final class Detector
{
    /**
     * The operand quotes the declaration as written, from after `use` to the
     * closing brace, so spacing survives verbatim.
     *
     * @return list<stdClass>
     */
    public static function detect(string $source): array
    {
        $parser = (new ParserFactory())->createForNewestSupportedVersion();
        $nodes = $parser->parse($source) ?? [];

        $diagnostics = [];
        foreach ((new NodeFinder())->findInstanceOf($nodes, GroupUse::class) as $node) {
            $start = $node->getStartFilePos();
            $end = $node->getEndFilePos();
            $newline = strrpos(substr($source, 0, $start), "\n");
            $diagnostic = new stdClass();
            $diagnostic->offset = $start;
            $diagnostic->line = $node->getStartLine();
            $diagnostic->column = $newline === false ? $start + 1 : $start - $newline;
            $diagnostic->operand = substr($source, $start + 4, $end - $start - 4);
            $diagnostics[] = $diagnostic;
        }

        return $diagnostics;
    }
}

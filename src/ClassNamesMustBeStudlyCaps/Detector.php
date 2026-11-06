<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\ClassNamesMustBeStudlyCaps;

use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\Instanceof_;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\StaticPropertyFetch;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Identifier;
use PhpParser\Node\IntersectionType;
use PhpParser\Node\Name;
use PhpParser\Node\NullableType;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Catch_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Enum_;
use PhpParser\Node\Stmt\GroupUse;
use PhpParser\Node\Stmt\Interface_;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\Node\Stmt\Property;
use PhpParser\Node\Stmt\Trait_;
use PhpParser\Node\Stmt\TraitUse;
use PhpParser\Node\Stmt\Use_;
use PhpParser\Node\UnionType;
use PhpParser\NodeFinder;
use PhpParser\ParserFactory;
use ReflectionClass;
use StdClass;

/**
 * Detection is lexical: the convention judges the written casing of every
 * class-name reference, never the declared casing. The declared name only
 * informs the suggested replacement, and only when it is itself StudlyCaps.
 */
final class Detector
{
    /** Phpdoc tags whose first argument is a type expression. */
    private const array TYPE_TAGS = ['param', 'return', 'var', 'throws'];

    /** Phpdoc scalar and keyword types; never class names. */
    private const array BUILTIN_TYPES = [
        'array', 'array-key', 'bool', 'boolean', 'callable', 'callable-string',
        'class-string', 'double', 'false', 'float', 'int', 'int-mask',
        'int-mask-of', 'integer', 'iterable', 'key-of', 'list', 'literal-string',
        'mixed', 'negative-int', 'never', 'non-empty-array', 'non-empty-list',
        'non-empty-string', 'non-falsy-string', 'null', 'numeric',
        'numeric-string', 'object', 'parent', 'positive-int', 'resource',
        'scalar', 'self', 'static', 'string', 'true', 'truthy-string',
        'value-of', 'void',
    ];

    /** StudlyCaps tolerates one trailing underscore for reserved-word collisions (PHP-Parser's Class_, Use_). */
    private const string STUDLY = '/\A[A-Z][A-Za-z0-9]*_?\z/';

    /**
     * @return list<StdClass>
     */
    public static function detect(string $source): array
    {
        $parser = (new ParserFactory())->createForNewestSupportedVersion();
        $nodes = $parser->parse($source) ?? [];

        $context = self::context($nodes);
        $finder = new NodeFinder();

        $diagnostics = [];

        foreach (self::references($nodes, $finder) as $name) {
            $last = self::lastPart($name->toString());

            if (
                in_array(strtolower($last), ['self', 'parent', 'static'], true)
                || preg_match(self::STUDLY, $last) === 1
            ) {
                continue;
            }

            $written = $name->toCodeString();
            $offset = $name->getStartFilePos() + strlen($written) - strlen($last);

            $diagnostics[] = self::diagnostic(
                $source,
                $offset,
                $last,
                self::expected($written, $last, $context),
            );
        }

        foreach (self::declarations($nodes, $finder) as $identifier) {
            if (preg_match(self::STUDLY, $identifier->name) === 1) {
                continue;
            }

            $diagnostics[] = self::diagnostic(
                $source,
                $identifier->getStartFilePos(),
                $identifier->name,
                ucfirst($identifier->name),
            );
        }

        $seen = [];
        foreach ($finder->find($nodes, static fn (Node $node): bool => $node->getComments() !== []) as $node) {
            foreach ($node->getComments() as $comment) {
                if ($comment instanceof Doc === false) {
                    continue;
                }

                $start = $comment->getStartFilePos();
                if (isset($seen[$start])) {
                    continue;
                }
                $seen[$start] = true;

                foreach (self::docblockNames($comment->getText()) as $found) {
                    $written = $found['written'];
                    $diagnostics[] = self::diagnostic(
                        $source,
                        $start + $found['offset'],
                        $written,
                        self::expected($written, $written, $context),
                    );
                }
            }
        }

        usort($diagnostics, self::byOffset(...));

        return $diagnostics;
    }

    /**
     * Every AST position where a class name is referenced.
     *
     * @param array<Node> $nodes
     * @return list<Name>
     */
    private static function references(array $nodes, NodeFinder $finder): array
    {
        $names = [];

        /** Collects Name nodes out of nullable, union, and intersection types. */
        $collectType = null;
        $collectType = static function (?Node $node) use (&$names, &$collectType): void {
            if ($node instanceof Name) {
                $names[] = $node;
                return;
            }
            if ($node instanceof NullableType) {
                $collectType($node->type);
                return;
            }
            if (($node instanceof UnionType) || ($node instanceof IntersectionType)) {
                foreach ($node->types as $inner) {
                    $collectType($inner);
                }
            }
        };

        foreach ($finder->findInstanceOf($nodes, New_::class) as $node) {
            if ($node->class instanceof Name) {
                $names[] = $node->class;
            }
        }

        foreach ($finder->findInstanceOf($nodes, Instanceof_::class) as $node) {
            if ($node->class instanceof Name) {
                $names[] = $node->class;
            }
        }

        foreach ($finder->findInstanceOf($nodes, StaticCall::class) as $node) {
            if ($node->class instanceof Name) {
                $names[] = $node->class;
            }
        }

        foreach ($finder->findInstanceOf($nodes, StaticPropertyFetch::class) as $node) {
            if ($node->class instanceof Name) {
                $names[] = $node->class;
            }
        }

        foreach ($finder->findInstanceOf($nodes, ClassConstFetch::class) as $node) {
            if ($node->class instanceof Name) {
                $names[] = $node->class;
            }
        }

        foreach ($finder->findInstanceOf($nodes, Catch_::class) as $node) {
            foreach ($node->types as $type) {
                $names[] = $type;
            }
        }

        foreach ($finder->findInstanceOf($nodes, TraitUse::class) as $node) {
            foreach ($node->traits as $trait) {
                $names[] = $trait;
            }
        }

        foreach ($finder->findInstanceOf($nodes, Class_::class) as $node) {
            if ($node->extends instanceof Name) {
                $names[] = $node->extends;
            }
            foreach ($node->implements as $implements) {
                $names[] = $implements;
            }
        }

        foreach ($finder->findInstanceOf($nodes, Interface_::class) as $node) {
            foreach ($node->extends as $extends) {
                $names[] = $extends;
            }
        }

        foreach ($finder->findInstanceOf($nodes, Enum_::class) as $node) {
            foreach ($node->implements as $implements) {
                $names[] = $implements;
            }
        }

        foreach ($finder->findInstanceOf($nodes, Use_::class) as $node) {
            foreach ($node->uses as $use) {
                $type = $use->type === Use_::TYPE_UNKNOWN ? $node->type : $use->type;
                if ($type === Use_::TYPE_FUNCTION || $type === Use_::TYPE_CONSTANT) {
                    continue;
                }
                $names[] = $use->name;
            }
        }

        foreach ($finder->findInstanceOf($nodes, GroupUse::class) as $node) {
            foreach ($node->uses as $use) {
                $type = $use->type === Use_::TYPE_UNKNOWN ? $node->type : $use->type;
                if ($type === Use_::TYPE_FUNCTION || $type === Use_::TYPE_CONSTANT) {
                    continue;
                }
                $names[] = $use->name;
            }
        }

        foreach ($finder->findInstanceOf($nodes, Param::class) as $node) {
            $collectType($node->type);
        }

        foreach ($finder->findInstanceOf($nodes, Property::class) as $node) {
            $collectType($node->type);
        }

        foreach ($finder->findInstanceOf($nodes, FunctionLike::class) as $node) {
            $collectType($node->getReturnType());
        }

        return $names;
    }

    /**
     * Declaration names of classes, interfaces, traits, and enums.
     *
     * @param array<Node> $nodes
     * @return list<Identifier>
     */
    private static function declarations(array $nodes, NodeFinder $finder): array
    {
        $declarations = [];

        foreach ([Class_::class, Interface_::class, Trait_::class, Enum_::class] as $classLike) {
            foreach ($finder->findInstanceOf($nodes, $classLike) as $node) {
                if ($node->name instanceof Identifier) {
                    $declarations[] = $node->name;
                }
            }
        }

        return $declarations;
    }

    /**
     * Class-name tokens inside the type expressions of docblock type tags.
     * Prose elsewhere in the docblock is not a type position and is ignored.
     *
     * @return list<array{offset: int, written: string}>
     */
    private static function docblockNames(string $text): array
    {
        $found = [];

        $tags = implode('|', self::TYPE_TAGS);
        preg_match_all('/@(?:' . $tags . ')\s+(\S+)/', $text, $tagMatches, PREG_OFFSET_CAPTURE | PREG_SET_ORDER);

        foreach ($tagMatches as $tagMatch) {
            [$typeExpression, $typeOffset] = [$tagMatch[1][0], $tagMatch[1][1]];

            preg_match_all(
                '/[\\\\A-Za-z_\x80-\xff][A-Za-z0-9_\x80-\xff\\\\-]*/',
                $typeExpression,
                $tokenMatches,
                PREG_OFFSET_CAPTURE,
            );

            foreach ($tokenMatches[0] as [$token, $tokenOffset]) {
                // An array-shape key is not a class name; a key is the token
                // immediately followed by a colon. Shape values stay checked.
                $after = substr($typeExpression, $tokenOffset + strlen($token));
                if (preg_match('/\A\s*:/', $after) === 1) {
                    continue;
                }

                $last = str_contains($token, '\\') ? (string) substr($token, (int) strrpos($token, '\\') + 1) : $token;

                if (
                    in_array(strtolower($last), self::BUILTIN_TYPES, true)
                    || preg_match(self::STUDLY, $last) === 1
                ) {
                    continue;
                }

                $found[] = [
                    'offset' => $typeOffset + $tokenOffset + strlen($token) - strlen($last),
                    'written' => $last,
                ];
            }
        }

        return $found;
    }

    /**
     * The file's namespace and class-like import map (case-insensitive alias
     * to fully qualified name), used to suggest the declared StudlyCaps form.
     *
     * @param array<Node> $nodes
     * @return StdClass&object{namespace: string, imports: array<string, string>}
     */
    private static function context(array $nodes): StdClass
    {
        $namespace = '';
        $imports = [];

        $finder = new NodeFinder();

        foreach ($finder->findInstanceOf($nodes, Namespace_::class) as $node) {
            if ($node->name instanceof Name) {
                $namespace = $node->name->toString();
            }
        }

        foreach ($finder->findInstanceOf($nodes, Use_::class) as $node) {
            foreach ($node->uses as $use) {
                $type = $use->type === Use_::TYPE_UNKNOWN ? $node->type : $use->type;
                if ($type === Use_::TYPE_FUNCTION || $type === Use_::TYPE_CONSTANT) {
                    continue;
                }
                $full = $use->name->toString();
                $alias = $use->alias instanceof Identifier ? $use->alias->name : self::lastPart($full);
                $imports[strtolower($alias)] = $full;
            }
        }

        foreach ($finder->findInstanceOf($nodes, GroupUse::class) as $node) {
            foreach ($node->uses as $use) {
                $type = $use->type === Use_::TYPE_UNKNOWN ? $node->type : $use->type;
                if ($type === Use_::TYPE_FUNCTION || $type === Use_::TYPE_CONSTANT) {
                    continue;
                }
                $full = $node->prefix->toString() . '\\' . $use->name->toString();
                $alias = $use->alias instanceof Identifier ? $use->alias->name : self::lastPart($full);
                $imports[strtolower($alias)] = $full;
            }
        }

        return (object) ['namespace' => $namespace, 'imports' => $imports];
    }

    /**
     * The suggested StudlyCaps form: the declared name when the symbol
     * resolves and its declared name is StudlyCaps, otherwise the written
     * name with an uppercased first letter (stdClass becomes StdClass).
     *
     * @param StdClass&object{namespace: string, imports: array<string, string>} $context
     */
    private static function expected(string $writtenName, string $writtenLast, StdClass $context): string
    {
        foreach (self::candidates($writtenName, $context) as $candidate) {
            if (
                class_exists($candidate) === false
                && interface_exists($candidate) === false
                && trait_exists($candidate) === false
                && enum_exists($candidate) === false
            ) {
                continue;
            }

            $declaredLast = self::lastPart((new ReflectionClass($candidate))->getName());

            if (preg_match(self::STUDLY, $declaredLast) === 1) {
                return $declaredLast;
            }

            return ucfirst($writtenLast);
        }

        return ucfirst($writtenLast);
    }

    /**
     * Resolution candidates in PHP's order: imports, then the current
     * namespace, then the global root as a message-quality fallback.
     *
     * @param StdClass&object{namespace: string, imports: array<string, string>} $context
     * @return list<string>
     */
    private static function candidates(string $writtenName, StdClass $context): array
    {
        $namespace = $context->namespace;
        $imports = $context->imports;

        if (str_starts_with($writtenName, '\\')) {
            return [ltrim($writtenName, '\\')];
        }

        $candidates = [];

        if (str_contains($writtenName, '\\')) {
            $first = (string) strstr($writtenName, '\\', true);
            if (isset($imports[strtolower($first)])) {
                $candidates[] = $imports[strtolower($first)] . substr($writtenName, strlen($first));
            }
            if ($namespace !== '') {
                $candidates[] = $namespace . '\\' . $writtenName;
            }

            return $candidates;
        }

        if (isset($imports[strtolower($writtenName)])) {
            $candidates[] = $imports[strtolower($writtenName)];
        }
        if ($namespace !== '') {
            $candidates[] = $namespace . '\\' . $writtenName;
        }
        $candidates[] = $writtenName;

        return $candidates;
    }

    private static function lastPart(string $name): string
    {
        $parts = explode('\\', $name);

        return (string) end($parts);
    }

    private static function diagnostic(string $source, int $offset, string $written, string $expected): StdClass
    {
        $newline = strrpos(substr($source, 0, $offset), "\n");

        $diagnostic = new StdClass();
        $diagnostic->offset = $offset;
        $diagnostic->line = substr_count($source, "\n", 0, $offset) + 1;
        $diagnostic->column = $newline === false ? $offset + 1 : $offset - $newline;
        $diagnostic->written = $written;
        $diagnostic->expected = $expected;

        return $diagnostic;
    }

    private static function byOffset(StdClass $a, StdClass $b): int
    {
        $left = property_exists($a, 'offset') && is_int($a->offset) ? $a->offset : 0;
        $right = property_exists($b, 'offset') && is_int($b->offset) ? $b->offset : 0;

        return $left <=> $right;
    }
}

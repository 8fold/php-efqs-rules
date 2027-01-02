<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\FilesMustImportClassNames;

use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsRules\FilesMustImportClassNames\Message;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use stdClass;
use WeakMap;

use Eightfold\EfqsRules\PHPCSSniffCategory;

/**
 * PHPCS applies suppression annotations before a sniff can intervene, so this MUST
 * convention is only non-ignorable when the run disables annotations (see README).
 *
 * Detection is token-native: PHPCS carries qualified names as single
 * T_NAME_QUALIFIED or T_NAME_FULLY_QUALIFIED tokens, so positions are correct
 * by construction. Import use declarations are exempt, while trait use stays
 * flagged, matching the AST detection. Docblocks and string literals are
 * exempt by token type.
 */
final class PHPCSSniff implements Sniff
{
    #[Query]
    public static function categoryName(): string
    {
        return PHPCSSniffCategory::Files->value;
    }

    private const string CODE = 'Diagnostic';

    /**
     * Tokens that close the statement a name belongs to; reaching one while
     * scanning back means the name is not part of a use statement.
     */
    private const array STATEMENT_ENDS = [
        T_SEMICOLON,
        T_OPEN_TAG,
        T_OPEN_TAG_WITH_ECHO,
        T_CLOSE_TAG,
        T_OPEN_CURLY_BRACKET,
        T_CLOSE_CURLY_BRACKET,
        T_OPEN_USE_GROUP,
        T_CLOSE_USE_GROUP,
    ];

    /** Scopes in which `use` imports a trait, never a class name. */
    private const array CLASS_LIKE = [T_CLASS, T_INTERFACE, T_TRAIT, T_ANON_CLASS, T_ENUM];

    /**
     * Namespace and imported names are facts about the whole file; computing
     * them once per file keeps per-name detection from rescanning the tokens.
     *
     * @var WeakMap<File, array{count: int, namespace: string, imported: array<string, true>}>|null
     */
    private static ?WeakMap $fileFacts = null;

    /** @return list<int|string> */
    #[Query]
    public function register(): array
    {
        return [T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED, T_NAME_RELATIVE, T_STRING];
    }

    #[Query]
    public function process(File $phpcsFile, int $stackPtr): int
    {
        /**
         * @var list<array{code: int|string, content: string, conditions: array<int, int|string>}> $tokens
         */
        $tokens = $phpcsFile->getTokens();

        if (self::isImportUse($tokens, $stackPtr)) {
            return $stackPtr;
        }

        if (
            $tokens[$stackPtr]['code'] === T_STRING
            && self::isSameNamespaceClassReference($phpcsFile, $tokens, $stackPtr) === false
        ) {
            return $stackPtr;
        }

        $diagnostic = new stdClass();
        $diagnostic->operand = $tokens[$stackPtr]['content'];

        $phpcsFile->addError(
            Message::combined($diagnostic),
            $stackPtr,
            self::CODE,
        );

        return $stackPtr;
    }

    /**
     * The name belongs to a use statement only when `use` is the statement's
     * keyword; trait use sits inside a class-like scope and is not exempt.
     *
     * @param list<array{code: int|string, conditions: array<int, int|string>, ...}> $tokens
     */
    #[Query]
    private static function isImportUse(array $tokens, int $position): bool
    {
        for ($statement = $position - 1; $statement >= 0; --$statement) {
            $code = $tokens[$statement]['code'];
            if (in_array($code, self::STATEMENT_ENDS, true)) {
                return false;
            }

            if ($code === T_USE) {
                return array_intersect(
                    self::CLASS_LIKE,
                    array_merge($tokens[$position]['conditions'], $tokens[$statement]['conditions']),
                ) === [];
            }

            if ($code === T_NAMESPACE) {
                return true;
            }
        }

        return false;
    }

    /**
     * A bare name is a same-namespace class reference only when its token
     * context is a class position and the namespace contains that class.
     *
     * @param list<array{code: int|string, content: string, conditions: array<int, int|string>}> $tokens
     */
    #[Query]
    private static function isSameNamespaceClassReference(File $file, array $tokens, int $position): bool
    {
        $facts = self::factsFor($file, $tokens);
        if ($facts['namespace'] === '') {
            return false;
        }

        $name = $tokens[$position]['content'];
        if (
            str_contains($name, '\\')
            || isset($facts['imported'][$name])
            || self::isDeclaredName($tokens, $position)
            || self::isClassReferenceContext($tokens, $position) === false
        ) {
            return false;
        }

        $className = $facts['namespace'] . '\\' . $name;

        return class_exists($className)
            || interface_exists($className)
            || trait_exists($className)
            || enum_exists($className);
    }

    /**
     * @param list<array{code: int|string, content: string, conditions: array<int, int|string>}> $tokens
     * @return array{count: int, namespace: string, imported: array<string, true>}
     */
    #[Query]
    private static function factsFor(File $file, array $tokens): array
    {
        self::$fileFacts ??= new WeakMap();
        $count = count($tokens);
        if (isset(self::$fileFacts[$file]) && self::$fileFacts[$file]['count'] === $count) {
            return self::$fileFacts[$file];
        }

        $namespace = self::namespaceName($tokens);
        $imported = [];
        if ($namespace !== '') {
            $imported = self::importedNames($tokens);
        }

        self::$fileFacts[$file] = ['count' => $count, 'namespace' => $namespace, 'imported' => $imported];

        return self::$fileFacts[$file];
    }

    /**
     * @param list<array{code: int|string, content: string, conditions: array<int, int|string>}> $tokens
     * @return array<string, true>
     */
    #[Query]
    private static function importedNames(array $tokens): array
    {
        $names = [];
        foreach ($tokens as $position => $token) {
            if (
                in_array(
                    $token['code'],
                    [T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED],
                    true,
                )
                && self::isClassImportUse($tokens, $position)
            ) {
                $names[self::importedName($tokens, $position)] = true;
            }
        }

        return $names;
    }

    /**
     * @param list<array{code: int|string, content: string, conditions: array<int, int|string>}> $tokens
     */
    #[Query]
    private static function isClassImportUse(array $tokens, int $position): bool
    {
        if (self::isImportUse($tokens, $position) === false) {
            return false;
        }

        $usePosition = self::previousToken($tokens, $position, T_USE);
        if ($usePosition === null) {
            return false;
        }

        for ($cursor = $usePosition + 1; $cursor < $position; ++$cursor) {
            if (
                in_array($tokens[$cursor]['code'], [T_FUNCTION, T_CONST], true)
                || in_array(strtolower($tokens[$cursor]['content']), ['function', 'const'], true)
            ) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param list<array{code: int|string, content: string, conditions: array<int, int|string>}> $tokens
     */
    #[Query]
    private static function importedName(array $tokens, int $position): string
    {
        $next = self::nextSignificant($tokens, $position);
        if ($next !== null && $tokens[$next]['code'] === T_AS) {
            $alias = self::nextSignificant($tokens, $next);
            if ($alias !== null) {
                return $tokens[$alias]['content'];
            }
        }

        $parts = explode('\\', $tokens[$position]['content']);

        return (string) end($parts);
    }

    /**
     * @param list<array{code: int|string, content: string, conditions: array<int, int|string>}> $tokens
     */
    #[Query]
    private static function isDeclaredName(array $tokens, int $position): bool
    {
        $previous = self::previousSignificant($tokens, $position);
        if ($previous !== null && in_array($tokens[$previous]['code'], self::CLASS_LIKE, true)) {
            return true;
        }

        return false;
    }

    /**
     * @param list<array{code: int|string, content: string, conditions: array<int, int|string>}> $tokens
     */
    #[Query]
    private static function isClassReferenceContext(array $tokens, int $position): bool
    {
        $previous = self::previousSignificant($tokens, $position);
        $next = self::nextSignificant($tokens, $position);
        $previousCode = null;
        if ($previous !== null) {
            $previousCode = $tokens[$previous]['code'];
        }

        $nextCode = null;
        if ($next !== null) {
            $nextCode = $tokens[$next]['code'];
        }

        if (
            in_array($previousCode, [T_NEW, T_INSTANCEOF, T_EXTENDS, T_IMPLEMENTS, T_ATTRIBUTE], true)
            || (
                $previousCode === T_USE
                && array_intersect(self::CLASS_LIKE, $tokens[$position]['conditions']) !== []
            )
            || (
                in_array($previousCode, [',', T_COMMA], true)
                && self::isHeritageListContext($tokens, $position)
            )
            || $nextCode === T_DOUBLE_COLON
            || $nextCode === T_VARIABLE
            || in_array($previousCode, ['|', '&'], true)
            || in_array($nextCode, ['|', '&'], true)
        ) {
            return true;
        }

        return in_array($previousCode, [':', T_NULLABLE], true)
            && in_array(
                $nextCode,
                ['{', ';', ',', T_OPEN_CURLY_BRACKET, T_SEMICOLON, T_COMMA, T_CLOSE_PARENTHESIS],
                true,
            );
    }

    /**
     * @param list<array{code: int|string, conditions: array<int, int|string>, ...}> $tokens
     */
    #[Query]
    private static function isHeritageListContext(array $tokens, int $position): bool
    {
        for ($cursor = $position - 1; $cursor >= 0; --$cursor) {
            $code = $tokens[$cursor]['code'];
            if (in_array($code, self::STATEMENT_ENDS, true)) {
                return false;
            }

            if (in_array($code, [T_EXTENDS, T_IMPLEMENTS], true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<array{code: int|string, content: string, conditions: array<int, int|string>}> $tokens
     */
    #[Query]
    private static function namespaceName(array $tokens): string
    {
        foreach ($tokens as $position => $token) {
            if ($token['code'] !== T_NAMESPACE) {
                continue;
            }

            return self::namespaceSegments($tokens, $position);
        }

        return '';
    }

    /**
     * @param list<array{code: int|string, content: string, conditions: array<int, int|string>}> $tokens
     */
    #[Query]
    private static function namespaceSegments(array $tokens, int $position): string
    {
        $parts = [];
        $count = count($tokens);
        for ($cursor = $position + 1; $cursor < $count; ++$cursor) {
            $current = $tokens[$cursor];
            if (in_array($current['code'], [T_SEMICOLON, T_OPEN_CURLY_BRACKET], true)) {
                break;
            }

            if (
                $current['code'] === T_STRING
                || $current['code'] === T_NAME_QUALIFIED
                || $current['code'] === T_NAME_FULLY_QUALIFIED
            ) {
                $parts[] = $current['content'];
            }
        }

        return implode('\\', $parts);
    }

    /**
     * @param list<array{code: int|string, content: string, conditions: array<int, int|string>}> $tokens
     */
    #[Query]
    private static function previousSignificant(array $tokens, int $position): ?int
    {
        for ($cursor = $position - 1; $cursor >= 0; --$cursor) {
            if ($tokens[$cursor]['code'] !== T_WHITESPACE) {
                return $cursor;
            }
        }

        return null;
    }

    /**
     * @param list<array{code: int|string, content: string, conditions: array<int, int|string>}> $tokens
     */
    #[Query]
    private static function nextSignificant(array $tokens, int $position): ?int
    {
        $count = count($tokens);
        for ($cursor = $position + 1; $cursor < $count; ++$cursor) {
            if ($tokens[$cursor]['code'] !== T_WHITESPACE) {
                return $cursor;
            }
        }

        return null;
    }

    /**
     * @param list<array{code: int|string, content: string, conditions: array<int, int|string>}> $tokens
     */
    #[Query]
    private static function previousToken(array $tokens, int $position, int|string $target): ?int
    {
        for ($cursor = $position - 1; $cursor >= 0; --$cursor) {
            if ($tokens[$cursor]['code'] === $target) {
                return $cursor;
            }
        }

        return null;
    }
}

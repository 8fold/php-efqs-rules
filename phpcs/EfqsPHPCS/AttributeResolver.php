<?php

declare(strict_types=1);

namespace Eightfold\EfqsPHPCS;

use Eightfold\EfqsContracts\Callables\Query;
use PHP_CodeSniffer\Util\Tokens;

final class AttributeResolver
{
    /**
     * @param list<array{code: int|string, content: string, conditions: array<int, int|string>}> $tokens
     */
    #[Query]
    public static function hasAttribute(array $tokens, int $class, string $target): bool
    {
        $imports = self::imports($tokens);
        $position = self::previousMeaningful($tokens, $class - 1);
        while ($position !== null) {
            $code = $tokens[$position]['code'];
            if (in_array($code, [T_ABSTRACT, T_FINAL, T_READONLY], true)) {
                $position = self::previousMeaningful($tokens, $position - 1);
                continue;
            }

            if ($code !== T_ATTRIBUTE_END) {
                return false;
            }

            $attributeStart = self::attributeStart($tokens, $position);
            if ($attributeStart === null) {
                return false;
            }

            $name = self::attributeName($tokens, $attributeStart, $position);
            if (self::resolvesTo($name, $imports, $target)) {
                return true;
            }

            $position = self::previousMeaningful($tokens, $attributeStart - 1);
        }

        return false;
    }

    /**
     * @param list<array{code: int|string, content: string, conditions: array<int, int|string>}> $tokens
     * @return array<string, string>
     */
    #[Query]
    private static function imports(array $tokens): array
    {
        $imports = [];
        for ($position = 0, $count = count($tokens); $position < $count; ++$position) {
            if (
                $tokens[$position]['code'] !== T_USE
                || array_intersect(
                    [T_CLASS, T_TRAIT, T_ANON_CLASS, T_ENUM],
                    $tokens[$position]['conditions'],
                ) !== []
            ) {
                continue;
            }

            $statement = [];
            // phpcs:ignore EfqsPHPCS.ControlStructures.LoopsShouldNotBeNested.Diagnostic -- Token walk: outer collects use statements, inner @phpstan-ignore efqs.loopsShouldNotBeNested (Token walk: outer collects use statements, inner)
            for (++$position; $position < $count; ++$position) {
                if ($tokens[$position]['code'] === T_SEMICOLON) {
                    break;
                }

                if (in_array($tokens[$position]['code'], Tokens::$emptyTokens, true)) {
                    continue;
                }

                $statement[] = $tokens[$position];
            }

            // phpcs:ignore EfqsPHPCS.ControlStructures.LoopsShouldNotBeNested.Diagnostic -- Import expansion inside the token walk. @phpstan-ignore efqs.loopsShouldNotBeNested (Import expansion inside the token walk.)
            foreach (self::entries($statement) as $entry) {
                [$name, $alias] = $entry;
                $imports[$alias] = ltrim($name, '\\');
            }
        }

        return $imports;
    }

    /**
     * @param list<array{code: int|string, content: string, conditions: array<int, int|string>}> $statement
     * @return list<array{string, string}>
     */
    #[Query]
    private static function entries(array $statement): array
    {
        $open = null;
        foreach ($statement as $index => $token) {
            if ($token['code'] === T_OPEN_USE_GROUP) {
                $open = $index;
                break;
            }
        }

        if ($open !== null) {
            $prefix = self::text(array_slice($statement, 0, $open));
            $close = $open + 1;
            while ($close < count($statement) && $statement[$close]['code'] !== T_CLOSE_USE_GROUP) {
                ++$close;
            }

            $entries = self::split(array_slice($statement, $open + 1, $close - $open - 1));

            return array_map(
                static fn (array $entry): array => self::entry($entry, $prefix),
                $entries,
            );
        }

        return array_map(
            static fn (array $entry): array => self::entry($entry, ''),
            self::split($statement),
        );
    }

    /**
     * @param list<array{code: int|string, content: string, conditions: array<int, int|string>}> $tokens
     * @return list<list<array{code: int|string, content: string, conditions: array<int, int|string>}>>
     */
    #[Query]
    private static function split(array $tokens): array
    {
        $entries = [];
        $entry = [];
        foreach ($tokens as $token) {
            if ($token['code'] === T_COMMA) {
                if ($entry !== []) {
                    $entries[] = $entry;
                    $entry = [];
                }

                continue;
            }

            $entry[] = $token;
        }

        if ($entry !== []) {
            $entries[] = $entry;
        }

        return $entries;
    }

    /**
     * @param list<array{code: int|string, content: string, conditions: array<int, int|string>}> $entry
     * @return array{string, string}
     */
    #[Query]
    private static function entry(array $entry, string $prefix): array
    {
        $as = null;
        foreach ($entry as $index => $token) {
            if ($token['code'] === T_AS) {
                $as = $index;
                break;
            }
        }

        $name = rtrim($prefix, '\\') . '\\' . self::text(
            ($as === null) ? $entry : array_slice($entry, 0, $as)
        );
        $name = ltrim($name, '\\');
        $alias = ($as === null)
            ? basename(str_replace('\\', '/', $name))
            : self::text(array_slice($entry, $as + 1));

        return [$name, $alias];
    }

    /**
     * @param list<array{code: int|string, content: string, conditions: array<int, int|string>}> $tokens
     */
    #[Query]
    private static function text(array $tokens): string
    {
        $text = '';
        foreach ($tokens as $token) {
            $text .= $token['content'];
        }

        return $text;
    }

    /**
     * @param array<string, string> $imports
     */
    #[Query]
    private static function resolvesTo(string $name, array $imports, string $target): bool
    {
        $name = ltrim($name, '\\');
        $target = ltrim($target, '\\');

        return $name === $target || ($imports[$name] ?? null) === $target;
    }

    /**
     * @param list<array{code: int|string, content: string, conditions: array<int, int|string>}> $tokens
     */
    #[Query]
    private static function attributeStart(array $tokens, int $end): ?int
    {
        for ($position = $end - 1; $position >= 0; --$position) {
            if ($tokens[$position]['code'] === T_ATTRIBUTE) {
                return $position;
            }
        }

        return null;
    }

    /**
     * @param list<array{code: int|string, content: string, conditions: array<int, int|string>}> $tokens
     */
    #[Query]
    private static function attributeName(array $tokens, int $start, int $end): string
    {
        $name = '';
        for ($position = $start + 1; $position < $end; ++$position) {
            $code = $tokens[$position]['code'];
            if ($code === T_OPEN_PARENTHESIS || $code === T_ATTRIBUTE_END) {
                break;
            }

            if (in_array($code, Tokens::$emptyTokens, true)) {
                continue;
            }

            $name .= $tokens[$position]['content'];
        }

        return $name;
    }

    /**
     * @param list<array{code: int|string, content: string, conditions: array<int, int|string>}> $tokens
     */
    #[Query]
    private static function previousMeaningful(array $tokens, int $position): ?int
    {
        for (; $position >= 0; --$position) {
            if (in_array($tokens[$position]['code'], Tokens::$emptyTokens, true)) {
                continue;
            }

            return $position;
        }

        return null;
    }
}

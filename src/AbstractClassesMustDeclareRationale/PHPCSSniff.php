<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\AbstractClassesMustDeclareRationale;

use Eightfold\EfqsContracts\AbstractRationale;
use Eightfold\EfqsRules\PHPCSSniffCategory;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;
use stdClass;

/**
 * PHPCS resolves attribute names from tokens because it has no AST name
 * resolver. Direct imports, aliases, and fully-qualified names are supported.
 */
final class PHPCSSniff implements Sniff
{
    private const string CODE = 'Diagnostic';

    /** @return list<int|string> */
    public function register(): array
    {
        return [T_CLASS];
    }

    public static function categoryName(): string
    {
        return PHPCSSniffCategory::Classes->value;
    }

    public function process(File $phpcsFile, int $stackPtr): int
    {
        /** @var list<array{code: int|string, content: string, conditions: array<int, int|string>}> $tokens */
        $tokens = $phpcsFile->getTokens();

        if (self::isAbstract($tokens, $stackPtr) === false || self::hasRationale($tokens, $stackPtr)) {
            return $stackPtr;
        }

        $name = self::className($tokens, $stackPtr);
        if ($name === null) {
            return $stackPtr;
        }

        $diagnostic = new stdClass();
        $diagnostic->className = $name;

        $phpcsFile->addError(
            Message::combined($diagnostic),
            $stackPtr,
            self::CODE,
        );

        return $stackPtr;
    }

    /**
     * @param list<array{code: int|string, content: string, conditions: array<int, int|string>}> $tokens
     */
    private static function isAbstract(array $tokens, int $class): bool
    {
        return self::abstractPosition($tokens, $class) !== null;
    }

    /**
     * @param list<array{code: int|string, content: string, conditions: array<int, int|string>}> $tokens
     */
    private static function hasRationale(array $tokens, int $class): bool
    {
        $abstract = self::abstractPosition($tokens, $class);
        if ($abstract === null) {
            return false;
        }

        $imports = self::imports($tokens);
        $position = self::previousMeaningful($tokens, $abstract - 1);
        while ($position !== null && $tokens[$position]['code'] === T_ATTRIBUTE_END) {
            $attributeStart = self::attributeStart($tokens, $position);
            if ($attributeStart === null) {
                return false;
            }

            $name = self::attributeName($tokens, $attributeStart, $position);
            if (self::resolvesToRationale($name, $imports)) {
                return true;
            }

            $position = self::previousMeaningful($tokens, $attributeStart - 1);
        }

        return false;
    }

    /**
     * The `abstract` modifier may be separated from `class` by other modifiers
     * (`abstract readonly class`), so walk back past them rather than bailing
     * at the first non-abstract token. Attributes sit before `abstract` and are
     * not part of this walk.
     *
     * @param list<array{code: int|string, content: string, conditions: array<int, int|string>}> $tokens
     */
    private static function abstractPosition(array $tokens, int $class): ?int
    {
        for ($position = $class - 1; $position >= 0; --$position) {
            $code = $tokens[$position]['code'];
            if (in_array($code, Tokens::$emptyTokens, true)) {
                continue;
            }

            if ($code === T_ABSTRACT) {
                return $position;
            }

            if ($code === T_READONLY) {
                continue;
            }

            return null;
        }

        return null;
    }

    /**
     * @param list<array{code: int|string, content: string, conditions: array<int, int|string>}> $tokens
     */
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
     * @return array<string, string>
     */
    private static function imports(array $tokens): array
    {
        $imports = [];
        $count = count($tokens);
        for ($position = 0; $position < $count; ++$position) {
            if (
                $tokens[$position]['code'] !== T_USE
                || array_intersect([T_CLASS, T_TRAIT, T_ANON_CLASS, T_ENUM], $tokens[$position]['conditions']) !== []
            ) {
                continue;
            }

            $name = '';
            $alias = null;
            for (++$position; $position < $count; ++$position) {
                $code = $tokens[$position]['code'];
                if ($code === T_SEMICOLON) {
                    break;
                }
                if ($code === T_AS) {
                    $alias = '';
                    continue;
                }
                if (in_array($code, Tokens::$emptyTokens, true)) {
                    continue;
                }
                if ($alias !== null) {
                    $alias .= $tokens[$position]['content'];
                    continue;
                }
                $name .= $tokens[$position]['content'];
            }

            $name = trim($name);
            $alias = ($alias === null) ? basename(str_replace('\\', '/', $name)) : trim($alias);
            if ($name !== '' && $alias !== '') {
                $imports[$alias] = ltrim($name, '\\');
            }
        }

        return $imports;
    }

    /**
     * @param list<array{code: int|string, content: string, conditions: array<int, int|string>}> $tokens
     */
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

    /** @param array<string, string> $imports */
    private static function resolvesToRationale(string $name, array $imports): bool
    {
        $name = ltrim($name, '\\');
        if ($name === AbstractRationale::class) {
            return true;
        }

        return isset($imports[$name]) && ($imports[$name] === AbstractRationale::class);
    }

    /**
     * @param list<array{code: int|string, content: string, conditions: array<int, int|string>}> $tokens
     */
    private static function className(array $tokens, int $class): ?string
    {
        for ($position = $class + 1, $count = count($tokens); $position < $count; ++$position) {
            $code = $tokens[$position]['code'];
            if (in_array($code, Tokens::$emptyTokens, true)) {
                continue;
            }

            if ($code === T_STRING) {
                return $tokens[$position]['content'];
            }

            return null;
        }

        return null;
    }
}

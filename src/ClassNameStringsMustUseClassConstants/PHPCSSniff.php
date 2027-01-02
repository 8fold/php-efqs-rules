<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\ClassNameStringsMustUseClassConstants;

use Eightfold\EfqsContracts\Callables\Query;
use Eightfold\EfqsRules\ClassNameStringsMustUseClassConstants\Message;

use Eightfold\EfqsRules\PHPCSSniffCategory;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use stdClass;

/**
 * PHPCS cannot use PHPStan's reflection model, so resolved-only detection uses
 * the consumer's loaded class, interface, enum, and trait symbols.
 */
final class PHPCSSniff implements Sniff
{
    private const string CODE = 'Diagnostic';

    #[Query]
    public static function categoryName(): string
    {
        return PHPCSSniffCategory::Classes->value;
    }

    /** @return list<int|string> */
    #[Query]
    public function register(): array
    {
        return [T_CONSTANT_ENCAPSED_STRING];
    }

    #[Query]
    public function process(File $phpcsFile, int $stackPtr): int
    {
        /** @var list<array{code: int|string, content: string}> $tokens */
        $tokens = $phpcsFile->getTokens();
        $content = $tokens[$stackPtr]['content'] ?? null;
        if (is_string($content) === false) {
            return $stackPtr;
        }

        $className = self::className($content);

        if ($className === null || self::exists($className) === false) {
            return $stackPtr;
        }

        $diagnostic = new stdClass();
        $diagnostic->className = $className;

        $phpcsFile->addError(
            Message::combined($diagnostic),
            $stackPtr,
            self::CODE,
        );

        return $stackPtr;
    }

    #[Query]
    private static function className(string $content): ?string
    {
        $quote = $content[0] ?? '';
        if ($quote !== "'" && $quote !== '"') {
            return null;
        }

        $value = substr($content, 1, -1);
        if ($quote === "'") {
            $value = str_replace(['\\\\', "\\'"], ['\\', "'"], $value);
        } else {
            $value = stripcslashes($value);
        }

        $candidate = ltrim($value, '\\');
        if (
            $candidate === ''
            || (str_contains($candidate, '\\') === false && str_starts_with($value, '\\') === false)
            || preg_match('/^[A-Za-z_][A-Za-z0-9_]*(?:\\\\[A-Za-z_][A-Za-z0-9_]*)*$/', $candidate) !== 1
        ) {
            return null;
        }

        return $value;
    }

    #[Query]
    private static function exists(string $className): bool
    {
        $className = ltrim($className, '\\');

        return class_exists($className)
            || interface_exists($className)
            || enum_exists($className)
            || trait_exists($className);
    }
}

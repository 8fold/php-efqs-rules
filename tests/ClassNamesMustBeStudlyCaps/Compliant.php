<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ClassNamesMustBeStudlyCaps;

use DateTime;
use Exception;
use PhpParser\Node\Stmt\Use_;
use StdClass;
use Stringable;

// A class declaration in StudlyCaps is compliant. extends and implements
// reference SPL class-likes by their StudlyCaps declared names; declaration
// casing itself is already enforced by PSR-12's ValidClassName sniff.
final class CompliantClass extends Exception implements Stringable
{
    // A trait reference in a class-body use statement is StudlyCaps.
    use CompliantTrait;

    // A property type declaration is StudlyCaps.
    private StdClass $diagnostic;

    public function __construct()
    {
        $this->diagnostic = new StdClass();
    }

    // A method return type declaration is StudlyCaps.
    public function diagnostic(): StdClass
    {
        return $this->diagnostic;
    }

    public function __toString(): string
    {
        return 'compliant';
    }

    public static function create(): self
    {
        // self is a keyword, not a class name; there is nothing to case.
        return new self();
    }
}

/**
 * Docblock types are class references like any other; they are StudlyCaps.
 *
 * @param StdClass|DateTime $subject
 * @return array{StdClass, DateTime, DateTime|false, bool, string, CompliantClass, object}
 */
function compliantReferences(StdClass $diagnostic, StdClass|DateTime $subject, ?DateTime $at = null): array
{
    // Instantiation of a language-provided class uses the normalised
    // StudlyCaps casing, not the declared stdClass casing.
    $diagnostic = new StdClass();

    // Instantiation of an SPL class uses its StudlyCaps declared name.
    $at ??= new DateTime();

    // A static call references the StudlyCaps name.
    $epoch = DateTime::createFromFormat('U', '0');

    // instanceof references the StudlyCaps name.
    $isDiagnostic = $subject instanceof StdClass;

    // The ::class constant uses the StudlyCaps name; its value follows the
    // written casing, so this yields "StdClass".
    $name = StdClass::class;

    // A static call on a userland class references the StudlyCaps name.
    $instance = CompliantClass::create();

    // An anonymous class has no name; there is nothing to case.
    $anonymous = new class {
    };

    try {
        throw new CompliantClass();
    } catch (CompliantClass $caught) {
        // A catch type declaration uses the StudlyCaps name.
        $isDiagnostic = $isDiagnostic && $caught->getMessage() !== '';
    }

    return [$diagnostic, $at, $epoch, $isDiagnostic, $name, $instance, $anonymous];
}

/**
 * Array-shape keys are not class names: lowercase keys are not flagged,
 * while class names in shape values remain subject to the convention.
 *
 * @return array{line: int, name: class-string}
 */
function compliantShapes(): array
{
    // A single trailing underscore accommodates a reserved-word collision;
    // PHP-Parser's declared name Use_ is compliant.
    $type = Use_::TYPE_NORMAL;

    return ['line' => $type, 'name' => StdClass::class];
}

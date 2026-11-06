<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\ClassNamesMustBeStudlyCaps;

// An import written in the engine's declared casing is noncompliant: the
// directive requires the normalised StdClass at every reference, including
// use imports. Resolution is case-insensitive, so the normalisation is safe.
use stdClass;

// An import of an already-StudlyCaps name stays compliant on that line; the
// noncompliant references to it appear below.
use Exception;

// The class declaration itself is StudlyCaps — declaration casing is already
// enforced by PSR-12's ValidClassName sniff — so only its references to other
// class names are noncompliant here.
final class NoncompliantUserland
{
    // A trait reference in a class-body use statement is mis-cased; must be
    // CompliantTrait, matching the StudlyCaps declaration in
    // CompliantTrait.php.
    use compliantTrait;

    // A property type declaration repeats the imported non-StudlyCaps name.
    private stdClass $diagnostic;

    public function __construct()
    {
        $this->diagnostic = new stdClass();
    }
}

/**
 * Docblock types are class references like any other; the declared casing
 * stdClass and the mis-cased datetime are noncompliant.
 *
 * @param stdClass|datetime $subject
 * @return list<stdClass>
 */
function noncompliantReferences(stdClass $diagnostic, stdClass|datetime $subject): array
{
    // Instantiation in the declared casing; must be StdClass.
    $diagnostic = new stdClass();

    // A mis-cased reference to a StudlyCaps-declared SPL class; must be
    // DateTime. Casing is not anchored to the declared name in either
    // direction: the written name itself must be StudlyCaps.
    $at = new datetime();

    // A static call on a mis-cased class name; must be DateTime.
    $epoch = datetime::createFromFormat('U', '0');

    // instanceof in the declared casing; must be StdClass.
    $isDiagnostic = $subject instanceof stdClass;

    // ::class in the declared casing yields "stdClass"; writing StdClass
    // normalises both the reference and the ::class value.
    $name = stdClass::class;

    try {
        throw new Exception('noncompliant');
    } catch (exception $caught) {
        // A catch type declaration in lower case; must be Exception.
        $isDiagnostic = $isDiagnostic && $caught->getMessage() !== '';
    }

    return [$diagnostic, $at, $epoch, $isDiagnostic, $name];
}

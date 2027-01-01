<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\Configuration;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Eightfold\EfqsContracts\SubclassRationale;

/**
 * Behavioral guard for phpstan.neon: the checks we believe are enabled must
 * actually fire, and the strict-rules toggles we believe are off must stay
 * silent. A parameter can be set yet inert (the master-switch case), so the
 * assertion runs real analysis and reads error identifiers, never settings.
 *
 * Probes are generated into a unique temp directory per run: no fixture file
 * sits in tests/ for the repository's own analysis to trip over, and no
 * result-cache state can leak between runs.
 *
 * Adoption protocol for the strict-rules triage: when a toggle is enabled,
 * move its identifiers from DISABLED_IDENTIFIERS to the enabled probe and
 * its expectation list.
 */
#[SubclassRationale('PHPUnit test harness requires extending the test case base.')]
final class EffectiveAnalysisTest extends TestCase
{
    /** @var list<string> every identifier emitted by phpstan-strict-rules */
    private const array DISABLED_IDENTIFIERS = [
        'method.dynamicName',
        'property.dynamicName',
        'staticMethod.dynamicName',
        'staticProperty.dynamicName',
        'variable.dynamicName',
    ];

    #[Test]
    public function enabled_checks_produce_their_identifiers(): void
    {
        $identifiers = self::identifiersOf(self::enabledProbe());

        self::assertContains('class.nameCase', $identifiers);
        self::assertContains('efqs.filesMustImportClassNames', $identifiers);
        self::assertContains('efqs.filesMustNotGroupImportedClassNames', $identifiers);
        self::assertContains('efqs.classNameStringsMustUseClassConstants', $identifiers);
        self::assertContains('efqs.logicalOperandsMustBeInParentheses', $identifiers);
        self::assertContains('equal.notAllowed', $identifiers);
        self::assertContains('notEqual.notAllowed', $identifiers);
        self::assertContains('cast.useless', $identifiers);
        self::assertContains('backtick.notAllowed', $identifiers);
        self::assertContains('variable.implicitArray', $identifiers);
        self::assertContains('ternary.shortNotAllowed', $identifiers);
        self::assertContains('closure.useThis', $identifiers);
        self::assertContains('method.nameCase', $identifiers);
        self::assertContains('function.strict', $identifiers);
        self::assertContains('arrayFilter.strict', $identifiers);
        self::assertContains('constructor.call', $identifiers);
        self::assertContains('efqs.magicMethodsMustNotBeCalledDirectly', $identifiers);
        self::assertContains('foreach.valueOverwrite', $identifiers);
        self::assertContains('empty.notAllowed', $identifiers);
        self::assertContains('while.condNotBoolean', $identifiers);
        self::assertContains('constructor.missingParentCall', $identifiers);
        self::assertContains('plus.leftNonNumeric', $identifiers);
        self::assertContains('staticMethod.dynamicCall', $identifiers);
        self::assertContains('if.condNotBoolean', $identifiers);
        self::assertContains('booleanAnd.leftNotBoolean', $identifiers);
        self::assertContains('switch.type', $identifiers);
        self::assertContains('property.missingOverride', $identifiers);
        self::assertContains('offsetAccess.invalidOffset', $identifiers);
    }

    #[Test]
    public function disabled_strict_toggles_produce_none_of_their_identifiers(): void
    {
        $identifiers = self::identifiersOf(self::disabledProbe());

        self::assertSame([], array_values(array_intersect($identifiers, self::DISABLED_IDENTIFIERS)));
    }

    /**
     * One trigger per enabled check: group use (our no-group convention),
     * unparenthesized mixed logical operators (our parentheses convention),
     * and a mis-cased inline fully qualified name (native class.nameCase
     * plus our import convention — one line, two independent checks).
     */
    private static function enabledProbe(): string
    {
        return <<<'PHP'
        <?php

        declare(strict_types=1);

        use ArrayObject;
        use Foo\{Bar};

        $ready = true;
        $admin = false;
        $legacy = true;
        if ($ready && $admin || $legacy) {
        }

        $one = 1;
        $two = 2;
        $int = 1;
        $str = 'x';
        $equal = $one == $two;
        $different = $one != $two;
        $whole = (int) $one;
        $out = `echo hi`;
        $implicit[] = 1;
        $short = $one ?: 2;
        $list = [$one, $two];
        $found = in_array($one, $list);
        $filtered = array_filter($list);
        $empty = empty($str);

        $flag = true;
        $sum = $flag + 1;

        if ($int && $str) {
        }

        if ($str) {
        }

        switch ($int) {
            case 'one':
                break;
        }

        while ($int) {
            break;
        }

        $scratch = new \STDCLASS();

        $classNameString = 'Eightfold\EfqsRules\PHPStanRuleMust';

        function probeEnabledOverwrite(): void
        {
            $loop = 0;
            $items = [1, 2];
            foreach ($items as $loop) {
            }
            echo $loop;
        }

        class ProbeClosureBinding
        {
            public function make(): void
            {
                $self = $this;
                $closure = function () use ($self): void {
                };
            }
        }

        class ProbeCaseOverride extends ArrayObject
        {
            public function COUNT(): int
            {
                return 0;
            }
        }

        $override = new ProbeCaseOverride();
        $override->__construct();

        class ProbeNoParentCall extends ArrayObject
        {
            public function __construct()
            {
            }
        }

        class ProbeEnabledStatic
        {
            public static function go(): void
            {
            }
        }

        $probeStatic = new ProbeEnabledStatic();
        $probeStatic->go();

        class ProbePropertyOverrideParent
        {
            public int $x = 0;
        }

        class ProbePropertyOverrideChild extends ProbePropertyOverrideParent
        {
            public int $x = 1;
        }

        $arrayKeyProbe = [];
        $arrayKeyProbe[true] = 1;
        PHP;
    }

    /**
     * One trigger per disabled strict-rules toggle, written clean against
     * this repository's own conventions so only a drifted toggle can fire.
     */
    private static function disabledProbe(): string
    {
        return <<<'PHP'
        <?php

        declare(strict_types=1);

        use ArrayObject;

        $int = 1;
        $str = 'x';

        $name = 'int';
        $$name = 2;
        PHP;
    }

    /**
     * Runs the repository's real PHPStan configuration against the probe in
     * a throwaway directory and returns the reported identifiers.
     *
     * @return list<string>
     */
    private static function identifiersOf(string $source): array
    {
        $root = dirname(__DIR__, 4);
        $dir = sys_get_temp_dir() . '/efqs-config-probe-' . uniqid('', true);
        if (mkdir($dir) === false) {
            self::fail('Unable to create the probe directory.');
        }

        file_put_contents($dir . '/Probe.php', $source);

        $command = implode(' ', [
            escapeshellarg(PHP_BINARY),
            escapeshellarg($root . '/vendor/bin/phpstan'),
            'analyse',
            '--configuration=' . escapeshellarg($root . '/phpstan.neon'),
            '--error-format=json',
            '--no-progress',
            escapeshellarg($dir),
            '2>/dev/null',
        ]);

        $output = [];
        $exitCode = 0;
        exec($command, $output, $exitCode);

        unlink($dir . '/Probe.php');
        rmdir($dir);

        $decoded = json_decode(implode("\n", $output), true);
        if (is_array($decoded) === false || array_key_exists('files', $decoded) === false) {
            self::fail('PHPStan did not return a JSON result: ' . implode("\n", $output));
        }

        $files = $decoded['files'];
        if (is_array($files) === false) {
            self::fail('PHPStan returned a malformed files section.');
        }

        $identifiers = [];
        foreach ($files as $file) {
            if (is_array($file) === false) {
                continue;
            }

            $messages = $file['messages'] ?? [];
            if (is_array($messages) === false) {
                continue;
            }

            // phpcs:ignore EfqsPHPCS.ControlStructures.LoopsShouldNotBeNested.Diagnostic -- Iterating line→column error matrix. @phpstan-ignore efqs.loopsShouldNotBeNested (Iterating line→column error matrix.)
            foreach ($messages as $message) {
                if (is_array($message) === false) {
                    continue;
                }

                $identifier = $message['identifier'] ?? null;
                if (is_string($identifier)) {
                    $identifiers[] = $identifier;
                }
            }
        }

        return $identifiers;
    }
}

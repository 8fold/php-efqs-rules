<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\Configuration;

use Eightfold\EfqsRules\Configuration\ConfigurationLoader;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Eightfold\EfqsContracts\SubclassRationale;

#[SubclassRationale('PHPUnit test harness requires extending the test case base.')]
final class ConfigurationLoaderTest extends TestCase
{
    #[Test]
    public function invalid_convention_ids_are_rejected(): void
    {
        $path = $this->writeConfiguration(['LogicalOperandsMustBeInParentheses' => true]);

        try {
            ConfigurationLoader::load($path);
            self::fail('Expected a PascalCase convention ID to be rejected.');
        } catch (RuntimeException $exception) {
            self::assertStringContainsString('lowerCamel convention IDs', $exception->getMessage());
        } finally {
            unlink($path);
        }
    }

    #[Test]
    public function active_conventions_without_artifacts_are_rejected(): void
    {
        $path = $this->writeConfiguration(['nonexistentConvention' => true]);

        try {
            ConfigurationLoader::load($path);
            self::fail('Expected an active convention with no artifacts to be rejected.');
        } catch (RuntimeException $exception) {
            self::assertStringContainsString('nonexistentConvention', $exception->getMessage());
        } finally {
            unlink($path);
        }
    }

    #[Test]
    public function active_conventions_with_analyzer_artifacts_pass_without_a_manifest(): void
    {
        // The internal state: trialing on efqs-mono before an agents manifest exists. The
        // fixture lives outside the repository, so the manifest probe cannot fire here.
        $path = $this->writeConfiguration(['logicalOperandsMustBeInParentheses' => true]);

        try {
            self::assertSame(10, ConfigurationLoader::load($path)['level']);
        } finally {
            unlink($path);
        }
    }

    #[Test]
    public function inactive_conventions_without_artifacts_are_accepted(): void
    {
        // Pre-registration: the under-consideration state.
        $path = $this->writeConfiguration(['magicMethodsMustNotBeCalledDirectly' => false]);

        try {
            self::assertSame(10, ConfigurationLoader::load($path)['level']);
        } finally {
            unlink($path);
        }
    }

    /**
     * @param array<string, bool> $efqs
     */
    private function writeConfiguration(array $efqs): string
    {
        $path = tempnam(sys_get_temp_dir(), 'efqs-analysis-');
        if ($path === false) {
            self::fail('Unable to create a temporary configuration file.');
        }

        $configuration = var_export([
            'level' => 10,
            'phpVersion' => 80500,
            'paths' => [],
            'excludePaths' => [],
            'bootstrapFiles' => [],
            'ignoreErrors' => [],
            'efqs' => $efqs,
            'phpstan' => [
                'core' => [],
                'strict' => [],
            ],
            'extensions' => [],
            'disallowedCalls' => [
                'presets' => [],
                'allow' => [],
            ],
            'phpcs' => [
                'files' => [],
                'excludePatterns' => [],
            ],
        ], true);
        file_put_contents($path, "<?php\nreturn {$configuration};\n");

        return $path;
    }
}

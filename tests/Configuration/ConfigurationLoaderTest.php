<?php

declare(strict_types=1);

namespace Eightfold\EfqsRules\Tests\Configuration;

use Eightfold\EfqsRules\Configuration\ConfigurationLoader;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ConfigurationLoaderTest extends TestCase
{
    #[Test]
    public function mismatched_analyzer_flags_are_rejected(): void
    {
        $path = $this->writeConfiguration([
            'Eightfold\\EfqsRules\\LogicalOperandsMustBeInParentheses\\PHPStanRule' => true,
            'Eightfold\\EfqsRules\\LogicalOperandsMustBeInParentheses\\PHPCSSniff' => false,
        ]);

        try {
            ConfigurationLoader::load($path);
            self::fail('Expected mismatched analyzer flags to be rejected.');
        } catch (RuntimeException $exception) {
            self::assertStringContainsString('LogicalOperandsMustBeInParentheses', $exception->getMessage());
        } finally {
            unlink($path);
        }
    }

    #[Test]
    public function lone_analyzer_keys_are_accepted(): void
    {
        $path = $this->writeConfiguration([
            'Eightfold\\EfqsRules\\LogicalOperandsMustBeInParentheses\\PHPStanRule' => true,
        ]);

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
            ],
        ], true);
        file_put_contents($path, "<?php\nreturn {$configuration};\n");

        return $path;
    }
}

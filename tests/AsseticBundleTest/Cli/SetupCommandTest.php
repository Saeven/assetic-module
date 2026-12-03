<?php

declare(strict_types=1);

namespace AsseticBundleTest\Cli;

use Fabiang\AsseticBundle\Cli\SetupCommand;
use Fabiang\AsseticBundle\Configuration;
use Fabiang\AsseticBundle\Service;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * @coversDefaultClass \Fabiang\AsseticBundle\Cli\SetupCommand
 */
final class SetupCommandTest extends TestCase
{

    private string $root;

    protected function setUp(): void
    {
        $this->root = TEST_CACHE_DIR . '/' . uniqid('setup_command_', true);
        mkdir($this->root);
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->root);
    }

    private function removeDirectory(string $path): void
    {
        chmod($path, 0755);
        foreach (scandir($path) as $entry) {
            if ('.' === $entry || '..' === $entry) {
                continue;
            }

            $entryPath = $path . '/' . $entry;
            if (is_dir($entryPath)) {
                $this->removeDirectory($entryPath);
            } else {
                unlink($entryPath);
            }
        }
        rmdir($path);
    }

    private function createTester(array $options): CommandTester
    {
        return new CommandTester(new SetupCommand(new Service(new Configuration($options))));
    }

    /**
     * @covers ::__construct
     */
    public function testCommandDefinition(): void
    {
        $command = new SetupCommand(new Service(new Configuration()));

        $this->assertSame('setup', $command->getName());
        $this->assertSame('Create cache and assets directories with valid permissions.', $command->getDescription());
    }

    /**
     * @covers ::execute
     * @covers ::createPath
     */
    public function testCreatesMissingDirectoriesWithDefaultMode(): void
    {
        $cachePath = $this->root . '/cache/nested';
        $webPath   = $this->root . '/public/nested';

        $tester = $this->createTester(['cachePath' => $cachePath, 'webPath' => $webPath]);

        $this->assertSame(0, $tester->execute([]));
        $this->assertDirectoryExists($cachePath);
        $this->assertDirectoryExists($webPath);

        $display = $tester->getDisplay();
        $this->assertStringContainsString('Cache path created "' . $cachePath . '" with mode "775"', $display);
        $this->assertStringContainsString('Web path created "' . $webPath . '" with mode "775"', $display);
    }

    /**
     * @covers ::execute
     * @covers ::createPath
     */
    public function testConfiguredUmaskIsUsedAsDirectoryMode(): void
    {
        $cachePath = $this->root . '/cache';

        $tester = $this->createTester(['cachePath' => $cachePath, 'webPath' => $this->root, 'umask' => 0700]);

        $this->assertSame(0, $tester->execute([]));
        $this->assertStringContainsString('Cache path created "' . $cachePath . '" with mode "700"', $tester->getDisplay());
        $this->assertSame(0700, fileperms($cachePath) & 0777);
    }

    /**
     * @covers ::execute
     * @covers ::createPath
     */
    public function testSkipsMissingAndExistingPaths(): void
    {
        $tester = $this->createTester(['cachePath' => null, 'webPath' => $this->root]);

        $this->assertSame(0, $tester->execute([]));

        $display = $tester->getDisplay();
        $this->assertStringContainsString('Creation of Cache path skipped - no path provided', $display);
        $this->assertStringContainsString(
            'Creation of Web path "' . $this->root . '" skipped - path exists with correct permissions',
            $display
        );
    }

    /**
     * @covers ::execute
     * @covers ::createPath
     */
    public function testSkipsEmptyWebPath(): void
    {
        $tester = $this->createTester(['cachePath' => $this->root, 'webPath' => '']);

        $this->assertSame(0, $tester->execute([]));
        $this->assertStringContainsString('Creation of Web path skipped - no path provided', $tester->getDisplay());
    }

    /**
     * @dataProvider getInaccessiblePermissionsProvider
     * @covers ::execute
     * @covers ::createPath
     */
    public function testFailsWhenExistingCachePathHasWrongPermissions(int $mode, string $expectedReason): void
    {
        $cachePath = $this->root . '/cache';
        mkdir($cachePath);
        chmod($cachePath, $mode);
        clearstatcache();

        if (is_readable($cachePath) && is_writable($cachePath)) {
            $this->markTestSkipped('File permissions are not enforced for the current user.');
        }

        $webPath = $this->root . '/public';
        $tester  = $this->createTester(['cachePath' => $cachePath, 'webPath' => $webPath]);

        $this->assertSame(1, $tester->execute([]));
        $this->assertStringContainsString(
            'Creation of Cache path "' . $cachePath . '" failed - path exists but ' . $expectedReason,
            $tester->getDisplay()
        );
        $this->assertDirectoryDoesNotExist($webPath, 'Web path must not be processed after the cache path failed');
    }

    public function getInaccessiblePermissionsProvider(): array
    {
        return [
            'not readable'             => [0300, 'is not readable'],
            'not writable'             => [0500, 'is not writable'],
            'neither readable/writable' => [0100, 'is neither readable nor writable'],
        ];
    }

    /**
     * @covers ::execute
     * @covers ::createPath
     */
    public function testFailsWhenWebPathCannotBeCreated(): void
    {
        $blocker = $this->root . '/blocker';
        touch($blocker);
        $webPath = $blocker . '/public';

        $tester = $this->createTester(['cachePath' => $this->root, 'webPath' => $webPath]);

        $warnings = [];
        set_error_handler(static function (int $errno, string $errstr) use (&$warnings): bool {
            $warnings[] = $errstr;

            return true;
        }, E_WARNING);

        try {
            $exitCode = $tester->execute([]);
        } finally {
            restore_error_handler();
        }

        $this->assertSame(1, $exitCode);
        $this->assertCount(1, $warnings);
        $this->assertStringContainsString('mkdir()', $warnings[0]);
        $this->assertStringContainsString('Web path "' . $webPath . '" could not be created.', $tester->getDisplay());
    }

}

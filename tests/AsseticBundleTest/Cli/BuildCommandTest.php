<?php

declare(strict_types=1);

namespace AsseticBundleTest\Cli;

use Fabiang\AsseticBundle\Cli\BuildCommand;
use Fabiang\AsseticBundle\Configuration;
use Fabiang\AsseticBundle\Service;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * @coversDefaultClass \Fabiang\AsseticBundle\Cli\BuildCommand
 */
final class BuildCommandTest extends TestCase
{

    private string $webPath;

    protected function setUp(): void
    {
        $this->webPath = TEST_PUBLIC_DIR . '/' . uniqid('build_command_', true);
        mkdir($this->webPath);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->webPath . '/*') as $file) {
            unlink($file);
        }
        rmdir($this->webPath);
    }

    /**
     * @covers ::__construct
     */
    public function testCommandDefinition(): void
    {
        $command = new BuildCommand(new Service(new Configuration()));

        $this->assertSame('build', $command->getName());
        $this->assertSame('Build all assets.', $command->getDescription());
    }

    /**
     * @covers ::__construct
     * @covers ::execute
     */
    public function testBuildsAndWritesAllAssets(): void
    {
        $configuration = new Configuration([
            'webPath'        => $this->webPath,
            'buildOnRequest' => false,
            'modules'        => [
                'test_application' => [
                    'root_path'   => TEST_ASSETS_DIR,
                    'collections' => [
                        'site_css' => [
                            'assets'  => ['css/global.css'],
                            'options' => ['output' => 'site.css'],
                        ],
                        'site_js'  => [
                            'assets'  => ['js/test.js'],
                            'options' => ['output' => 'site.js'],
                        ],
                    ],
                ],
            ],
        ]);

        $tester = new CommandTester(new BuildCommand(new Service($configuration)));

        $this->assertSame(0, $tester->execute([]));
        $this->assertTrue($configuration->getBuildOnRequest());
        $this->assertStringEqualsFile($this->webPath . '/site.css', file_get_contents(TEST_ASSETS_DIR . '/css/global.css'));
        $this->assertStringEqualsFile($this->webPath . '/site.js', file_get_contents(TEST_ASSETS_DIR . '/js/test.js'));
    }

}

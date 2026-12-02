<?php

declare(strict_types=1);

namespace AsseticBundleTest\Factory;

use Assetic\Asset\StringAsset;
use Assetic\AssetWriter;
use Fabiang\AsseticBundle\Configuration;
use Fabiang\AsseticBundle\Factory\ConfigurationFactory;
use Fabiang\AsseticBundle\Factory\FilterManagerFactory;
use Fabiang\AsseticBundle\Factory\WriterFactory;
use Fabiang\AsseticBundle\FilterManager;
use Interop\Container\ContainerInterface;
use PHPUnit\Framework\TestCase;
use Prophecy\PhpUnit\ProphecyTrait;

final class SimpleFactoriesTest extends TestCase
{

    use ProphecyTrait;

    private ?string $webPath = null;

    protected function tearDown(): void
    {
        if (null !== $this->webPath && is_dir($this->webPath)) {
            foreach (glob($this->webPath . '/*') as $file) {
                unlink($file);
            }
            rmdir($this->webPath);
        }
    }

    /**
     * @covers \Fabiang\AsseticBundle\Factory\ConfigurationFactory::__invoke
     */
    public function testConfigurationFactoryUsesAsseticConfigurationKey(): void
    {
        $container = $this->prophesize(ContainerInterface::class);
        $container->get('config')->willReturn([
            'assetic_configuration' => [
                'debug'   => true,
                'webPath' => '/var/www/public',
            ],
        ]);

        $configuration = (new ConfigurationFactory())($container->reveal(), Configuration::class);

        $this->assertInstanceOf(Configuration::class, $configuration);
        $this->assertTrue($configuration->isDebug());
        $this->assertSame('/var/www/public', $configuration->getWebPath());
    }

    /**
     * @covers \Fabiang\AsseticBundle\Factory\FilterManagerFactory::__invoke
     */
    public function testFilterManagerFactoryCreatesFilterManager(): void
    {
        $container = $this->prophesize(ContainerInterface::class)->reveal();

        $this->assertInstanceOf(
            FilterManager::class,
            (new FilterManagerFactory())($container, FilterManager::class)
        );
    }

    /**
     * @covers \Fabiang\AsseticBundle\Factory\WriterFactory::__invoke
     */
    public function testWriterFactoryWritesIntoConfiguredWebPath(): void
    {
        $this->webPath = TEST_PUBLIC_DIR . '/' . uniqid('writer_factory_', true);
        mkdir($this->webPath);

        $container = $this->prophesize(ContainerInterface::class);
        $container->get('AsseticConfiguration')->willReturn(new Configuration(['webPath' => $this->webPath]));

        $writer = (new WriterFactory())($container->reveal(), AssetWriter::class);
        $this->assertInstanceOf(AssetWriter::class, $writer);

        $asset = new StringAsset('body {}');
        $asset->setTargetPath('written.css');
        $writer->writeAsset($asset);

        $this->assertStringEqualsFile($this->webPath . '/written.css', 'body {}');
    }

}

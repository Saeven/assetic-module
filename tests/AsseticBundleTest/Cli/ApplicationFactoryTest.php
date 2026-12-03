<?php

declare(strict_types=1);

namespace AsseticBundleTest\Cli;

use Fabiang\AsseticBundle\Cli\ApplicationFactory;
use Fabiang\AsseticBundle\Cli\BuildCommand;
use Fabiang\AsseticBundle\Cli\SetupCommand;
use Fabiang\AsseticBundle\Configuration;
use Fabiang\AsseticBundle\Service;
use Interop\Container\ContainerInterface;
use PHPUnit\Framework\TestCase;
use Prophecy\PhpUnit\ProphecyTrait;
use Symfony\Component\Console\Application;

/**
 * @coversDefaultClass \Fabiang\AsseticBundle\Cli\ApplicationFactory
 */
final class ApplicationFactoryTest extends TestCase
{

    use ProphecyTrait;

    /**
     * @covers ::__invoke
     */
    public function testCreatesConsoleApplicationWithCommands(): void
    {
        $container = $this->prophesize(ContainerInterface::class);
        $container->get('AsseticService')
            ->shouldBeCalled()
            ->willReturn(new Service(new Configuration()));

        $application = (new ApplicationFactory())($container->reveal(), 'Fabiang\AsseticBundle\Cli');

        $this->assertInstanceOf(Application::class, $application);
        $this->assertSame('AsseticBundle', $application->getName());
        $this->assertSame('3.x', $application->getVersion());
        $this->assertInstanceOf(BuildCommand::class, $application->find('build'));
        $this->assertInstanceOf(SetupCommand::class, $application->find('setup'));
    }

}

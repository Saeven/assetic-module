<?php

declare(strict_types=1);

namespace AsseticBundleTest;

use Fabiang\AsseticBundle\Listener;
use Fabiang\AsseticBundle\Module;
use Fabiang\AsseticBundle\Service;
use Fabiang\AsseticBundle\View\ViewHelperStrategy;
use Laminas\EventManager\EventManagerInterface;
use Laminas\Mvc\ApplicationInterface;
use Laminas\Mvc\MvcEvent;
use Laminas\ServiceManager\ServiceLocatorInterface;
use Laminas\View\Renderer\PhpRenderer;
use PHPUnit\Framework\TestCase;
use Prophecy\PhpUnit\ProphecyTrait;

/**
 * @coversDefaultClass \Fabiang\AsseticBundle\Module
 */
final class ModuleTest extends TestCase
{

    use ProphecyTrait;

    /**
     * @covers ::getConfig
     */
    public function testGetConfigReturnsModuleConfiguration(): void
    {
        $config = (new Module())->getConfig();

        $this->assertSame('Fabiang\AsseticBundle\Service', $config['service_manager']['aliases']['AsseticService']);
        $this->assertArrayHasKey(Service::class, $config['service_manager']['factories']);
        $this->assertSame(
            ViewHelperStrategy::class,
            $config['assetic_configuration']['rendererToStrategy'][PhpRenderer::class]
        );
    }

    /**
     * @covers ::onBootstrap
     */
    public function testListenerIsNotAttachedOnCli(): void
    {
        $this->assertSame('cli', PHP_SAPI);

        $event = $this->prophesize(MvcEvent::class);
        $event->getApplication()->shouldNotBeCalled();

        (new Module())->onBootstrap($event->reveal());
    }

    /**
     * @covers ::onBootstrap
     */
    public function testListenerIsAttachedForHttpRequests(): void
    {
        $eventManager = $this->prophesize(EventManagerInterface::class)->reveal();

        $listener = $this->prophesize(Listener::class);
        $listener->attach($eventManager)->shouldBeCalledOnce();

        $serviceManager = $this->prophesize(ServiceLocatorInterface::class);
        $serviceManager->get(Listener::class)->willReturn($listener->reveal());

        $application = $this->prophesize(ApplicationInterface::class);
        $application->getServiceManager()->willReturn($serviceManager->reveal());
        $application->getEventManager()->willReturn($eventManager);

        $event = $this->prophesize(MvcEvent::class);
        $event->getApplication()->shouldBeCalled()->willReturn($application->reveal());

        $module = new class extends Module {
            protected function isCli(): bool
            {
                return false;
            }
        };

        $module->onBootstrap($event->reveal());
    }

    /**
     * @covers ::isCli
     */
    public function testIsCliReflectsPhpSapi(): void
    {
        $module = new class extends Module {
            public function exposeIsCli(): bool
            {
                return $this->isCli();
            }
        };

        $this->assertSame(PHP_SAPI === 'cli', $module->exposeIsCli());
    }

}

<?php

declare(strict_types=1);

namespace AsseticBundleTest\Factory;

use Assetic;
use Fabiang\AsseticBundle\CacheBuster\NullStrategy;
use Fabiang\AsseticBundle\Configuration;
use Fabiang\AsseticBundle\Factory\ServiceFactory;
use Fabiang\AsseticBundle\Service;
use Interop\Container\ContainerInterface;
use Laminas\Http\PhpEnvironment\Request as HttpRequest;
use Mezzio\Helper\UrlHelper;
use Mezzio\Router\RouterInterface;
use PHPUnit\Framework\TestCase;
use Prophecy\PhpUnit\ProphecyTrait;
use Prophecy\Prophecy\ObjectProphecy;

/**
 * @coversDefaultClass \Fabiang\AsseticBundle\Factory\ServiceFactory
 */
final class ServiceFactoryTest extends TestCase
{

    use ProphecyTrait;

    private Assetic\AssetManager $assetManager;
    private Assetic\AssetWriter $assetWriter;
    private Assetic\FilterManager $filterManager;

    protected function setUp(): void
    {
        $this->assetManager  = new Assetic\AssetManager();
        $this->assetWriter   = new Assetic\AssetWriter(TEST_PUBLIC_DIR);
        $this->filterManager = new Assetic\FilterManager();
    }

    /**
     * @return ObjectProphecy<ContainerInterface>
     */
    private function prophesizeContainer(Configuration $configuration): ObjectProphecy
    {
        $container = $this->prophesize(ContainerInterface::class);
        $container->get('AsseticConfiguration')->willReturn($configuration);
        $container->get(Assetic\AssetManager::class)->willReturn($this->assetManager);
        $container->get(Assetic\AssetWriter::class)->willReturn($this->assetWriter);
        $container->get(Assetic\FilterManager::class)->willReturn($this->filterManager);

        return $container;
    }

    /**
     * @covers ::__invoke
     */
    public function testCreatesServiceWithDependenciesFromContainer(): void
    {
        $configuration = new Configuration(['baseUrl' => 'http://example.com']);

        $container = $this->prophesizeContainer($configuration);
        $container->has('AsseticCacheBuster')->willReturn(false);
        $container->get('AsseticCacheBuster')->shouldNotBeCalled();
        $container->get(UrlHelper::class)->shouldNotBeCalled();

        $service = (new ServiceFactory())($container->reveal(), Service::class);

        $this->assertInstanceOf(Service::class, $service);
        $this->assertSame($configuration, $service->getConfiguration());
        $this->assertSame($this->assetManager, $service->getAssetManager());
        $this->assertSame($this->assetWriter, $service->getAssetWriter());
        $this->assertSame($this->filterManager, $service->getFilterManager());
        $this->assertNull($service->getCacheBusterStrategy());
        $this->assertSame('http://example.com/', $configuration->getBaseUrl());
    }

    /**
     * @covers ::__invoke
     */
    public function testDetectsBaseUrlFromMezzioUrlHelperAndSetsCacheBuster(): void
    {
        $configuration = new Configuration(['baseUrl' => 'auto']);
        $this->assertTrue($configuration->detectBaseUrl());

        $urlHelper = new UrlHelper($this->prophesize(RouterInterface::class)->reveal());
        $urlHelper->setBasePath('/my-app');

        $cacheBuster = new NullStrategy();

        $container = $this->prophesizeContainer($configuration);
        $container->get(UrlHelper::class)->shouldBeCalled()->willReturn($urlHelper);
        $container->has('AsseticCacheBuster')->willReturn(true);
        $container->get('AsseticCacheBuster')->shouldBeCalled()->willReturn($cacheBuster);

        $service = (new ServiceFactory())($container->reveal(), Service::class);

        $this->assertSame('/my-app/', $configuration->getBaseUrl());
        $this->assertSame($cacheBuster, $service->getCacheBusterStrategy());
    }

    /**
     * @covers ::isMezzioApplication
     */
    public function testIsMezzioApplicationReflectsInstalledPackages(): void
    {
        $factory = new class extends ServiceFactory {
            public function exposeIsMezzioApplication(): bool
            {
                return $this->isMezzioApplication();
            }
        };

        $this->assertSame(class_exists(\Mezzio\Application::class), $factory->exposeIsMezzioApplication());
    }

    /**
     * @covers ::__invoke
     */
    public function testDetectsBaseUrlFromLaminasMvcRequest(): void
    {
        $configuration = new Configuration(['baseUrl' => 'auto']);

        $request = new HttpRequest();
        $request->setBaseUrl('/mvc-app');

        $container = $this->prophesizeContainer($configuration);
        $container->get(UrlHelper::class)->shouldNotBeCalled();
        $container->get('Request')->shouldBeCalled()->willReturn($request);
        $container->has('AsseticCacheBuster')->willReturn(false);

        (new MvcServiceFactory())($container->reveal(), Service::class);

        $this->assertSame('/mvc-app/', $configuration->getBaseUrl());
    }

    /**
     * @covers ::__invoke
     */
    public function testBaseUrlIsLeftUntouchedWhenRequestHasNoBaseUrl(): void
    {
        $configuration = new Configuration(['baseUrl' => 'auto']);

        $container = $this->prophesizeContainer($configuration);
        $container->get('Request')->shouldBeCalled()->willReturn(new \Laminas\Stdlib\Request());
        $container->has('AsseticCacheBuster')->willReturn(false);

        (new MvcServiceFactory())($container->reveal(), Service::class);

        $this->assertTrue($configuration->detectBaseUrl(), 'base URL is still in auto-detect mode');
    }

}

/**
 * Simulates an installation without Mezzio, i.e. a Laminas MVC application.
 */
final class MvcServiceFactory extends ServiceFactory
{

    protected function isMezzioApplication(): bool
    {
        return false;
    }

}

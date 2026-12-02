<?php

declare(strict_types=1);

namespace AsseticBundleTest\View;

use Assetic\Asset\StringAsset;
use Fabiang\AsseticBundle\View\NoneStrategy;
use Fabiang\AsseticBundle\View\StrategyInterface;
use Laminas\View\Renderer\RendererInterface;
use PHPUnit\Framework\TestCase;
use Prophecy\PhpUnit\ProphecyTrait;

/**
 * @covers \Fabiang\AsseticBundle\View\NoneStrategy
 * @covers \Fabiang\AsseticBundle\View\AbstractStrategy
 */
final class NoneStrategyTest extends TestCase
{

    use ProphecyTrait;

    private NoneStrategy $strategy;

    protected function setUp(): void
    {
        $this->strategy = new NoneStrategy();
    }

    public function testImplementsStrategyInterface(): void
    {
        $this->assertInstanceOf(StrategyInterface::class, $this->strategy);
    }

    public function testDefaults(): void
    {
        $this->assertNull($this->strategy->getRenderer());
        $this->assertNull($this->strategy->getBaseUrl());
        $this->assertNull($this->strategy->getBasePath());
        $this->assertFalse($this->strategy->isDebug());
        $this->assertTrue($this->strategy->isCombine());
    }

    public function testSettersAndGetters(): void
    {
        $renderer = $this->prophesize(RendererInterface::class)->reveal();

        $this->strategy->setRenderer($renderer);
        $this->strategy->setBaseUrl('http://example.com/');
        $this->strategy->setBasePath('assets/');
        $this->strategy->setDebug(true);
        $this->strategy->setCombine(false);

        $this->assertSame($renderer, $this->strategy->getRenderer());
        $this->assertSame('http://example.com/', $this->strategy->getBaseUrl());
        $this->assertSame('assets/', $this->strategy->getBasePath());
        $this->assertTrue($this->strategy->isDebug());
        $this->assertFalse($this->strategy->isCombine());

        $this->strategy->setRenderer(null);
        $this->assertNull($this->strategy->getRenderer());
    }

    public function testSetupAssetLeavesAssetUntouched(): void
    {
        $asset = new StringAsset('body {}');
        $asset->setTargetPath('style.css');

        $this->strategy->setupAsset($asset);

        $this->assertSame('style.css', $asset->getTargetPath());
        $this->assertSame([], $asset->getFilters());
    }

}

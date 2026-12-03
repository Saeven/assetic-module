<?php

declare(strict_types=1);

namespace AsseticBundleTest\CacheBuster;

use Assetic\Asset\FileAsset;
use Assetic\Factory\AssetFactory;
use Fabiang\AsseticBundle\CacheBuster\NullStrategy;
use PHPUnit\Framework\TestCase;

/**
 * @coversDefaultClass \Fabiang\AsseticBundle\CacheBuster\NullStrategy
 */
final class NullStrategyTest extends TestCase
{

    /**
     * @covers ::process
     */
    public function testTargetPathIsNotChanged(): void
    {
        $asset = new FileAsset(TEST_ASSETS_DIR . '/css/global.css');
        $asset->setTargetPath('css/global.css');

        $this->assertNull((new NullStrategy())->process($asset, new AssetFactory('')));
        $this->assertSame('css/global.css', $asset->getTargetPath());
    }

}

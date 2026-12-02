<?php

declare(strict_types=1);

namespace AsseticBundleTest\View;

use Assetic\Asset\AssetCollection;
use Assetic\Asset\StringAsset;
use Fabiang\AsseticBundle\View\ViewHelperStrategy;
use Laminas\View\Renderer\PhpRenderer;
use Laminas\View\Renderer\RendererInterface;
use PHPUnit\Framework\TestCase;
use Prophecy\PhpUnit\ProphecyTrait;

/**
 * @coversDefaultClass \Fabiang\AsseticBundle\View\ViewHelperStrategy
 */
final class ViewHelperStrategyTest extends TestCase
{

    use ProphecyTrait;

    private ViewHelperStrategy $strategy;
    private PhpRenderer $renderer;

    protected function setUp(): void
    {
        $this->renderer = new PhpRenderer();
        $this->strategy = new ViewHelperStrategy();
        $this->strategy->setRenderer($this->renderer);
    }

    /**
     * @covers ::setupAsset
     * @covers ::str
     * @covers ::helper
     * @covers ::appendScript
     */
    public function testHeadPrefixedScriptIsAppendedToHeadScript(): void
    {
        $this->strategy->setupAsset($this->createAsset('js/head_main.js'));

        $this->assertSame(['js/head_main.js'], $this->getScriptSources('HeadScript'));
        $this->assertSame([], $this->getScriptSources('InlineScript'));
        $this->assertSame([], $this->getStylesheets());
    }

    /**
     * @covers ::setupAsset
     * @covers ::str
     * @covers ::helper
     * @covers ::appendScript
     */
    public function testRegularScriptIsAppendedToInlineScript(): void
    {
        $this->strategy->setupAsset($this->createAsset('js/main.JS'));

        $this->assertSame([], $this->getScriptSources('HeadScript'));
        $this->assertSame(['js/main.JS'], $this->getScriptSources('InlineScript'));
    }

    /**
     * @covers ::setupAsset
     * @covers ::str
     * @covers ::helper
     * @covers ::appendStylesheet
     */
    public function testStylesheetIsAppendedToHeadLinkWithBaseUrlAndBasePath(): void
    {
        $this->strategy->setBaseUrl('http://cdn.example.com/');
        $this->strategy->setBasePath('static/');

        $this->strategy->setupAsset($this->createAsset('css/site.css'));

        $this->assertSame(['http://cdn.example.com/static/css/site.css'], $this->getStylesheets());
        $this->assertSame([], $this->getScriptSources('HeadScript'));
        $this->assertSame([], $this->getScriptSources('InlineScript'));
    }

    /**
     * @covers ::setupAsset
     * @covers ::str
     * @covers ::helper
     */
    public function testUnknownExtensionAndMissingTargetPathAreIgnored(): void
    {
        $this->strategy->setupAsset($this->createAsset('images/logo.png'));
        $this->strategy->setupAsset(new StringAsset('no target path'));

        $this->assertSame([], $this->getScriptSources('HeadScript'));
        $this->assertSame([], $this->getScriptSources('InlineScript'));
        $this->assertSame([], $this->getStylesheets());
    }

    /**
     * @covers ::setupAsset
     * @covers ::str
     * @covers ::helper
     * @covers ::appendScript
     * @covers ::appendStylesheet
     */
    public function testCollectionIsSplitIntoSingleAssetsInDebugModeWithoutCombine(): void
    {
        $this->strategy->setDebug(true);
        $this->strategy->setCombine(false);

        $this->strategy->setupAsset($this->createCollection());

        // Assetic's collection iterator derives each leaf target path from the collection target path
        $this->assertSame(['combined_part_1.css', 'combined_part_2.css'], $this->getStylesheets());
        $this->assertSame([], $this->getScriptSources('InlineScript'));
    }

    /**
     * @covers ::setupAsset
     * @covers ::str
     * @covers ::helper
     * @covers ::appendStylesheet
     */
    public function testCollectionIsRenderedCombinedWhenCombineIsEnabled(): void
    {
        $this->strategy->setDebug(true);
        $this->strategy->setCombine(true);

        $this->strategy->setupAsset($this->createCollection());

        $this->assertSame(['combined.css'], $this->getStylesheets());
        $this->assertSame([], $this->getScriptSources('InlineScript'));
    }

    /**
     * @covers ::setupAsset
     * @covers ::helper
     * @covers ::appendScript
     * @covers ::appendStylesheet
     */
    public function testNonPhpRendererIsIgnored(): void
    {
        $renderer = $this->prophesize(RendererInterface::class)->reveal();
        $this->strategy->setRenderer($renderer);

        $this->strategy->setupAsset($this->createAsset('js/head_main.js'));
        $this->strategy->setupAsset($this->createAsset('css/site.css'));

        $this->assertSame($renderer, $this->strategy->getRenderer());
        $this->assertSame([], $this->getScriptSources('HeadScript'));
        $this->assertSame([], $this->getStylesheets());
    }

    private function createAsset(string $targetPath): StringAsset
    {
        $asset = new StringAsset('content');
        $asset->setTargetPath($targetPath);

        return $asset;
    }

    private function createCollection(): AssetCollection
    {
        $collection = new AssetCollection([
            new StringAsset('a {}'),
            new StringAsset('b {}'),
        ]);
        $collection->setTargetPath('combined.css');

        return $collection;
    }

    /**
     * @return array<int, string>
     */
    private function getScriptSources(string $helperName): array
    {
        $sources = [];
        foreach ($this->renderer->plugin($helperName) as $item) {
            $sources[] = $item->attributes['src'];
        }

        return $sources;
    }

    /**
     * @return array<int, string>
     */
    private function getStylesheets(): array
    {
        $stylesheets = [];
        foreach ($this->renderer->plugin('HeadLink') as $item) {
            $stylesheets[] = $item->href;
        }

        return $stylesheets;
    }

}

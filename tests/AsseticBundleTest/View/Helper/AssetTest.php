<?php

declare(strict_types=1);

namespace AsseticBundleTest\View\Helper;

use Assetic;
use Fabiang\AsseticBundle\Configuration;
use Fabiang\AsseticBundle\Exception\InvalidArgumentException;
use Fabiang\AsseticBundle\View\Helper\Asset;
use Laminas\ServiceManager\ServiceManager;
use PHPUnit\Framework\TestCase;

/**
 * @coversDefaultClass \Fabiang\AsseticBundle\View\Helper\Asset
 */
final class AssetTest extends TestCase
{

    private function createHelper(array $options = []): Asset
    {
        $configuration = new Configuration(array_merge([
            'webPath'        => TEST_PUBLIC_DIR,
            'baseUrl'        => 'http://cdn.example.com',
            'basePath'       => 'static',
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
                        'mixed'    => [
                            'assets'  => ['css/global.css', 'js/test.js'],
                            'options' => ['output' => 'mixed.css'],
                        ],
                        'images'   => [
                            'assets'  => ['images/*.png'],
                            'options' => ['output' => 'images.png'],
                        ],
                    ],
                ],
            ],
        ], $options));

        $container = new ServiceManager([
            'services' => [
                'AsseticConfiguration'         => $configuration,
                Assetic\AssetManager::class  => new Assetic\AssetManager(),
                Assetic\AssetWriter::class   => new Assetic\AssetWriter(TEST_PUBLIC_DIR),
                Assetic\FilterManager::class => new Assetic\FilterManager(),
            ],
        ]);

        return new Asset($container);
    }

    /**
     * @covers ::__construct
     * @covers ::__invoke
     * @covers ::setupAsset
     * @covers ::helper
     * @covers ::str
     * @covers ::getStylesheetTag
     */
    public function testRendersStylesheetTagWithDefaults(): void
    {
        $helper = $this->createHelper();

        $this->assertSame(
            '<link href="http://cdn.example.com/static/site.css" media="screen" rel="stylesheet" type="text/css">' . PHP_EOL,
            $helper('site_css')
        );
    }

    /**
     * @covers ::__invoke
     * @covers ::setupAsset
     * @covers ::helper
     * @covers ::getStylesheetTag
     */
    public function testRendersStylesheetTagWithCustomOptions(): void
    {
        $helper = $this->createHelper();

        $this->assertSame(
            '<link href="http://cdn.example.com/static/site.css" media="print" rel="alternate stylesheet" type="text/x-css">' . PHP_EOL,
            $helper('site_css', ['media' => 'print', 'rel' => 'alternate stylesheet', 'type' => 'text/x-css'])
        );
    }

    /**
     * @covers ::__invoke
     * @covers ::setupAsset
     * @covers ::helper
     * @covers ::getScriptTag
     */
    public function testRendersScriptTagWithDefaultAndCustomType(): void
    {
        $helper = $this->createHelper();

        $this->assertSame(
            '<script type="text/javascript" src="http://cdn.example.com/static/site.js"></script>' . PHP_EOL,
            $helper('site_js')
        );
        $this->assertSame(
            '<script type="module" src="http://cdn.example.com/static/site.js"></script>' . PHP_EOL,
            $helper('site_js', ['type' => 'module'])
        );
    }

    /**
     * @covers ::helper
     * @covers ::getScriptTag
     */
    public function testAttributeValuesAreEscaped(): void
    {
        $helper = $this->createHelper();

        $html = $helper('site_js', ['type' => 'text/javascript" onload="alert(1)']);

        $this->assertStringNotContainsString('" onload="', $html);
        $this->assertStringContainsString('type="text/javascript&quot; onload=&quot;alert(1)"', $html);
    }

    /**
     * @covers ::helper
     */
    public function testAddFileMTimeAppendsLastModifiedTimestamp(): void
    {
        $helper = $this->createHelper();
        $mtime  = filemtime(TEST_ASSETS_DIR . '/css/global.css');

        $this->assertStringContainsString(
            'href="http://cdn.example.com/static/site.css?' . $mtime . '"',
            $helper('site_css', ['addFileMTime' => true])
        );
        $this->assertStringNotContainsString('?', $helper('site_css', ['addFileMTime' => false]));
    }

    /**
     * @covers ::setupAsset
     * @covers ::helper
     */
    public function testDebugModeWithoutCombineRendersOneTagPerAsset(): void
    {
        $helper = $this->createHelper(['debug' => true, 'combine' => false, 'baseUrl' => '/', 'basePath' => null]);

        $html  = $helper('mixed');
        $lines = explode(PHP_EOL, rtrim($html, PHP_EOL));

        $this->assertCount(2, $lines);
        $this->assertSame('<link href="/mixed_global_1.css" media="screen" rel="stylesheet" type="text/css">', $lines[0]);
        // Leaf target paths inherit the collection's extension from Assetic's collection iterator
        $this->assertSame('<link href="/mixed_test_2.css" media="screen" rel="stylesheet" type="text/css">', $lines[1]);
    }

    /**
     * @covers ::setupAsset
     * @covers ::helper
     */
    public function testDebugModeWithCombineRendersSingleTag(): void
    {
        $helper = $this->createHelper(['debug' => true, 'combine' => true]);

        $this->assertSame(
            '<link href="http://cdn.example.com/static/mixed.css" media="screen" rel="stylesheet" type="text/css">' . PHP_EOL,
            $helper('mixed')
        );
    }

    /**
     * @covers ::helper
     */
    public function testUnsupportedExtensionRendersNoTag(): void
    {
        $helper = $this->createHelper();

        $this->assertSame(PHP_EOL, $helper('images'));
    }

    /**
     * @covers ::__invoke
     */
    public function testUnknownCollectionThrowsException(): void
    {
        $helper = $this->createHelper();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Collection "missing" does not exist.');

        $helper('missing');
    }

}

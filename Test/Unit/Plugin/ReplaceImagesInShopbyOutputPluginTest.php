<?php
declare(strict_types=1);

namespace Yireo\Webp2ForAmastyShopby\Test\Unit\Plugin;

use Amasty\Shopby\Plugin\Ajax\ProductListWrapper;
use Magento\Framework\View\LayoutInterface;
use PHPUnit\Framework\TestCase;
use Yireo\NextGenImages\Util\HtmlReplacer;
use Yireo\NextGenImages\Util\ShouldModifyOutput;
use Yireo\Webp2ForAmastyShopby\Plugin\ReplaceImagesInShopbyOutputPlugin;

class ReplaceImagesInShopbyOutputPluginTest extends TestCase
{
    public function testReplacesHtmlWhenOutputShouldBeModified(): void
    {
        $htmlReplacer = $this->createMock(HtmlReplacer::class);
        $htmlReplacer->expects($this->once())
            ->method('replace')
            ->with('<img src="a.png">')
            ->willReturn('<picture></picture>');

        $result = $this->createPlugin($htmlReplacer, true)
            ->afterAfterToHtml($this->createMock(ProductListWrapper::class), '<img src="a.png">');

        $this->assertSame('<picture></picture>', $result);
    }

    public function testSkipsReplacementWhenOutputShouldNotBeModified(): void
    {
        $htmlReplacer = $this->createMock(HtmlReplacer::class);
        $htmlReplacer->expects($this->never())->method('replace');

        $result = $this->createPlugin($htmlReplacer, false)
            ->afterAfterToHtml($this->createMock(ProductListWrapper::class), '<img src="a.png">');

        $this->assertSame('<img src="a.png">', $result);
    }

    public function testPassesLayoutToShouldModifyOutput(): void
    {
        $layout = $this->createMock(LayoutInterface::class);
        $shouldModifyOutput = $this->createMock(ShouldModifyOutput::class);
        $shouldModifyOutput->expects($this->once())
            ->method('shouldModifyOutput')
            ->with($this->identicalTo($layout))
            ->willReturn(false);

        $plugin = new ReplaceImagesInShopbyOutputPlugin(
            $this->createMock(HtmlReplacer::class),
            $shouldModifyOutput,
            $layout
        );

        $plugin->afterAfterToHtml($this->createMock(ProductListWrapper::class), '<img src="a.png">');
    }

    public function testReturnsNonStringResultUnchanged(): void
    {
        $htmlReplacer = $this->createMock(HtmlReplacer::class);
        $htmlReplacer->expects($this->never())->method('replace');
        $shouldModifyOutput = $this->createMock(ShouldModifyOutput::class);
        $shouldModifyOutput->expects($this->never())->method('shouldModifyOutput');
        $plugin = new ReplaceImagesInShopbyOutputPlugin(
            $htmlReplacer,
            $shouldModifyOutput,
            $this->createMock(LayoutInterface::class)
        );
        $subject = $this->createMock(ProductListWrapper::class);

        $this->assertNull($plugin->afterAfterToHtml($subject, null));
        $this->assertSame('', $plugin->afterAfterToHtml($subject, ''));
        $this->assertSame(['html' => 'foo'], $plugin->afterAfterToHtml($subject, ['html' => 'foo']));
    }

    public function testReturnsHtmlFromReplacerAsIs(): void
    {
        $htmlReplacer = $this->createMock(HtmlReplacer::class);
        $htmlReplacer->method('replace')->willReturnArgument(0);

        $result = $this->createPlugin($htmlReplacer, true)
            ->afterAfterToHtml($this->createMock(ProductListWrapper::class), '<div>no images</div>');

        $this->assertSame('<div>no images</div>', $result);
    }

    private function createPlugin(HtmlReplacer $htmlReplacer, bool $shouldModify): ReplaceImagesInShopbyOutputPlugin
    {
        $shouldModifyOutput = $this->createMock(ShouldModifyOutput::class);
        $shouldModifyOutput->method('shouldModifyOutput')->willReturn($shouldModify);

        return new ReplaceImagesInShopbyOutputPlugin(
            $htmlReplacer,
            $shouldModifyOutput,
            $this->createMock(LayoutInterface::class)
        );
    }
}

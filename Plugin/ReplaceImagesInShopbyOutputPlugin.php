<?php
declare(strict_types=1);

namespace Yireo\Webp2ForAmastyShopby\Plugin;

use Amasty\Shopby\Plugin\Ajax\ProductListWrapper;
use Magento\Framework\View\LayoutInterface;
use Yireo\NextGenImages\Util\HtmlReplacer;
use Yireo\NextGenImages\Util\ShouldModifyOutput;

class ReplaceImagesInShopbyOutputPlugin
{
    public function __construct(
        private readonly HtmlReplacer $htmlReplacer,
        private readonly ShouldModifyOutput $shouldModifyOutput,
        private readonly LayoutInterface $layout
    ) {
    }

    /**
     * @param ProductListWrapper $subject
     * @param mixed $result
     * @return mixed
     */
    public function afterAfterToHtml(ProductListWrapper $subject, mixed $result): mixed
    {
        if (!is_string($result) || $result === '') {
            return $result;
        }

        if (!$this->shouldModifyOutput->shouldModifyOutput($this->layout)) {
            return $result;
        }

        return $this->htmlReplacer->replace($result);
    }
}

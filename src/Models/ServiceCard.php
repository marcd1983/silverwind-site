<?php

namespace Antlion\SilverwindSite\Models;

use Antlion\SilverwindBlocks\Traits\CardDisplay;
use Antlion\SilverwindBlocks\Traits\HasAppearance;
use Antlion\SilverwindSite\Elements\ElementServices;
use Antlion\SilverwindSite\Pages\ServicePage;
use SilverStripe\Assets\Image;
use SilverStripe\Model\ModelData;
use SilverStripe\ORM\DataObject;

/**
 * One service page as a card in a Services block, like a Carousel card: the
 * page gives the image, title, summary and link; the block gives the card
 * style, the display options (CardDisplay) and the colours (HasAppearance),
 * the same for every card. Rendered by Includes/ServiceCard.ss.
 */
class ServiceCard extends ModelData
{
    use CardDisplay;
    use HasAppearance;

    public function __construct(private readonly ServicePage $page, private readonly ElementServices $block)
    {
        parent::__construct();
    }

    public function getPage(): ServicePage
    {
        return $this->page;
    }

    public function getTitle(): ?string
    {
        return $this->page->Title;
    }

    public function getSummary(): ?string
    {
        return $this->page->Summary;
    }

    public function Link(?string $action = null): string
    {
        return $this->page->Link($action);
    }

    /** The card image (CardDisplay looks for Image()) */
    public function Image(): Image
    {
        return $this->page->ServiceImage();
    }

    public function getCardHeading(): string
    {
        return $this->block->getCardHeading();
    }

    protected function cardDisplaySource(): ?DataObject
    {
        return $this->block;
    }

    public function getCardStyle(): string
    {
        return $this->block->getCardStyle();
    }

    protected function appearanceSetting(string $name): mixed
    {
        return $this->block->getField($name);
    }

    public function getHasBackgroundImage(): bool
    {
        return $this->cardHasBackgroundImage();
    }

    public function getBackgroundPosition(): string
    {
        return $this->cardImagePosition();
    }
}

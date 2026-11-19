<?php

namespace Antlion\SilverwindSite\Tests\Elements;

use Antlion\SilverwindSite\Elements\ElementServices;
use Antlion\SilverwindSite\Pages\ServiceHolderPage;
use Antlion\SilverwindSite\Pages\ServicePage;
use SilverStripe\Dev\SapphireTest;

class ElementServicesTest extends SapphireTest
{
    protected $usesDatabase = true;

    private array $services = [];

    protected function setUp(): void
    {
        parent::setUp();

        $holder = ServiceHolderPage::create(['Title' => 'Services']);
        $holder->write();
        foreach (['Design' => true, 'Paving' => true, 'Lighting' => false] as $title => $featured) {
            $page = ServicePage::create(['Title' => $title, 'ParentID' => $holder->ID, 'Featured' => $featured]);
            $page->write();
            $this->services[$title] = $page;
        }
    }

    public function testFeaturedAllAndChosen(): void
    {
        $block = ElementServices::create(['Source' => 'featured']);
        $this->assertEqualsCanonicalizing(['Design', 'Paving'], $block->getServiceList()->column('Title'));

        $block->Source = 'all';
        $this->assertCount(3, $block->getServiceList());

        $block->Source = 'selected';
        $block->write();
        $block->Services()->add($this->services['Lighting'], ['SortOrder' => 1]);
        $this->assertSame(['Lighting'], $block->getServiceList()->column('Title'));
    }

    public function testCarouselOptionsFollowTheSettings(): void
    {
        $block = ElementServices::create(['Source' => 'all', 'Appearance' => 'carousel', 'Loop' => true, 'Gap' => 'lg']);

        $this->assertTrue($block->IsCarousel());
        $options = $block->getSwiperOptions();
        $this->assertSame(36, $options['spaceBetween']);
        $this->assertSame(['slidesPerView' => 2.0], $options['breakpoints'][640]);
        $this->assertFalse($options['loop'], 'three services never fill three-wide slides plus one, so no loop');
        $this->assertJson($block->getSwiperOptionsJSON());
    }

    public function testCardsTakeTheBlocksLayoutAndColour(): void
    {
        $block = ElementServices::create([
            'Source' => 'all',
            'CardStyle' => 'horizontal',
            'HorizontalAlignment' => 'center',
            'ImageRatio' => '16x9',
            'BackgroundColor' => '#1f2937',
        ]);

        $cards = $block->getServiceCards();
        $this->assertCount(3, $cards);
        $card = $cards->first();
        $this->assertSame($this->services['Design']->Title, $card->Title);
        $this->assertSame($this->services['Design']->Link(), $card->Link());
        $this->assertSame('horizontal', $card->getCardStyle());
        $this->assertSame('aspect-video', $card->getCardFrameClass());
        $this->assertStringContainsString('center', $card->getCardTextAlignClass());
        $this->assertSame('background-color:#1f2937', $card->getBackgroundStyle());
        $this->assertSame('sw-tone-light', $card->getToneClass(), 'light text on a dark card colour');
        $this->assertNull($card->getCardImage(), 'no service image');
    }

    public function testDefaultsMatchTheOriginalServiceCard(): void
    {
        $card = ElementServices::create(['Source' => 'all'])->getServiceCards()->first();

        $this->assertSame('vertical', $card->getCardStyle());
        $this->assertSame('aspect-[4/3]', $card->getCardFrameClass(), '4:3 as before');
        $this->assertSame('', $card->getBackgroundStyle());
        $this->assertSame('', $card->getToneClass());
    }

    public function testOverlayCardsWithoutAColourAreLightOnDark(): void
    {
        $card = ElementServices::create(['Source' => 'all', 'CardStyle' => 'overlay'])->getServiceCards()->first();

        $this->assertSame('aspect-square', $card->getCardFrameClass(), 'automatic shape is square for overlay cards');
        $this->assertSame('sw-tone-light', $card->getCardToneClass());
    }

    public function testCentredAndFreeScrollingCarousel(): void
    {
        $options = ElementServices::create(['Appearance' => 'carousel', 'CenteredSlides' => true, 'FreeMode' => true])->getSwiperOptions();

        $this->assertTrue($options['centeredSlides']);
        $this->assertTrue($options['freeMode']);
    }

    public function testCmsFieldsMatchTheCarousel(): void
    {
        $fields = ElementServices::create()->getCMSFields();

        foreach (['CardStyle', 'HorizontalAlignment', 'ImageRatio', 'ImageFit', 'BackgroundColor', 'OverlayType', 'Tone', 'CenteredSlides', 'FreeMode'] as $name) {
            $this->assertNotNull($fields->dataFieldByName($name), "{$name} field");
        }
        $this->assertSame('Colour', $fields->fieldByName('Root.Main.BlockBackground')->Title());
    }

    public function testRendersEachCardStyle(): void
    {
        foreach (['vertical' => 'card ', 'horizontal' => 'sm:card-side', 'overlay' => 'flex-col justify-end aspect-square'] as $style => $marker) {
            $block = ElementServices::create(['Source' => 'all', 'CardStyle' => $style]);
            $block->write();
            $html = (string) $block->forTemplate();
            $this->assertStringContainsString($marker, $html, "{$style} markup");
            $this->assertStringContainsString($this->services['Paving']->Link(), $html);
            $this->assertSame(3, substr_count($html, '<article'), "{$style}: one card per service");
        }
    }

    public function testCardHeadingSitsBelowTheBlockTitle(): void
    {
        $this->assertSame('h3', ElementServices::create(['Title' => 'What we do', 'ShowTitle' => true])->getCardHeading());
        $this->assertSame('h2', ElementServices::create(['Title' => 'Hidden', 'ShowTitle' => false])->getCardHeading());
    }
}

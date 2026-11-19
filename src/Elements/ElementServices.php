<?php

namespace Antlion\SilverwindSite\Elements;

use Antlion\SilverwindBlocks\Controllers\BlockController;
use Antlion\SilverwindBlocks\Elements\ElementCard;
use Antlion\SilverwindBlocks\Style;
use Antlion\SilverwindBlocks\Traits\ArrangesFields;
use Antlion\SilverwindBlocks\Traits\CardDisplay;
use Antlion\SilverwindBlocks\Traits\HasAppearance;
use Antlion\SilverwindBlocks\Traits\HasColumns;
use Antlion\SilverwindBlocks\Traits\SwiperSettings;
use Antlion\SilverwindSite\Models\ServiceCard;
use Antlion\SilverwindSite\Pages\ServicePage;
use DNADesign\Elemental\Models\BaseElement;
use SilverStripe\Forms\CheckboxField;
use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\FieldGroup;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\GridField\GridField;
use SilverStripe\Forms\GridField\GridFieldAddExistingAutocompleter;
use SilverStripe\Forms\GridField\GridFieldDeleteAction;
use SilverStripe\Forms\NumericField;
use SilverStripe\Forms\OptionsetField;
use SilverStripe\ORM\DataObject;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\Model\List\SS_List;
use SilverStripe\ORM\ManyManyList;
use SilverStripe\Versioned\GridFieldArchiveAction;
use Symbiote\GridFieldExtensions\GridFieldAddExistingSearchButton;
use Symbiote\GridFieldExtensions\GridFieldOrderableRows;
use UncleCheese\DisplayLogic\Forms\Wrapper;

/**
 * Service pages as a grid or a carousel of cards.
 *
 * Built on silverwind-blocks' shared conventions, so it offers what its
 * Carousel block does: the card style and display options (CardDisplay), the
 * card Colour group (HasAppearance), and the Slideshow settings and swSwiper
 * component; plus the column fields of its Section grid. Each card is a
 * ServiceCard (page + this block's settings). The template is
 * templates/Antlion/SilverwindSite/Elements/ElementServices.ss.
 *
 * @property string $Source       featured | all | selected
 * @property string $Appearance   grid | carousel
 * @method ManyManyList<ServicePage> Services()
 */
class ElementServices extends BaseElement
{
    use ArrangesFields;
    use CardDisplay;
    use HasAppearance;
    use HasColumns;
    use SwiperSettings;

    private static string $table_name = 'ElementServices';

    private static string $singular_name = 'Services';

    private static string $plural_name = 'Services blocks';

    private static string $description = 'Service pages as a grid or carousel of cards';

    private static string $icon = 'font-icon-p-list';

    private static string $controller_class = BlockController::class;

    private static bool $uses_swiper = true;

    // Show/hide rules (display logic) only run in the full edit form
    private static bool $inline_editable = false;

    private static array $db = [
        ...self::SWIPER_DB,
        ...self::COLUMNS_DB,
        'Intro' => 'HTMLText',
        'Source' => "Enum('featured,all,selected','featured')",
        'Appearance' => "Enum('grid,carousel','grid')",
        'Gap' => Style::DB_SPACING,
        'PerViewSmall' => 'Decimal(3,1)',
        'PerViewMedium' => 'Decimal(3,1)',
        'PerViewLarge' => 'Decimal(3,1)',
        'CardStyle' => "Enum('vertical,horizontal,overlay','vertical')",
        ...self::CARD_DISPLAY_DB,
        // Colour for all the cards: card colour, overlay, text colour
        ...self::BACKGROUND_DB,
        'CenteredSlides' => 'Boolean',
        'FreeMode' => 'Boolean',
    ];

    private static array $defaults = [
        ...self::SWIPER_DEFAULTS,
        ...self::GRADIENT_DEFAULTS,
        'OverlayOpacity' => 55,
        'Loop' => false,
        'Speed' => 500,
        'ColumnsSmall' => 1,
        'ColumnsMedium' => 2,
        'ColumnsLarge' => 3,
        'PerViewSmall' => 1.2,
        'PerViewMedium' => 2,
        'PerViewLarge' => 3,
    ];

    private static array $many_many = [
        'Services' => ServicePage::class,
    ];

    private static array $many_many_extraFields = [
        'Services' => [
            'SortOrder' => 'Int',
        ],
    ];

    public function getType(): string
    {
        return _t(__CLASS__ . '.BlockType', 'Services');
    }

    public function getCMSFields(): FieldList
    {
        $this->beforeUpdateCMSFields(function (FieldList $fields) {
            $fields->removeByName([...array_keys(self::SWIPER_DB), 'Source', 'Services', 'CenteredSlides', 'FreeMode']);

            // The choice that changes what the other fields mean goes first
            $fields->insertBefore('Title', OptionsetField::create('Source', _t(__CLASS__ . '.Source', 'Which services'), [
                'featured' => _t(__CLASS__ . '.SourceFeatured', 'Featured services (ticked "Featured service" on the page)'),
                'all' => _t(__CLASS__ . '.SourceAll', 'All services'),
                'selected' => _t(__CLASS__ . '.SourceSelected', 'Choose services'),
            ]));

            $this->introField($fields);

            if ($this->isInDB()) {
                $grid = GridField::create('Services', _t(__CLASS__ . '.Services', 'Services'), $this->Services()->sort('SortOrder'));
                $grid->getConfig()
                    ->removeComponentsByType([
                        GridFieldAddExistingAutocompleter::class,
                        GridFieldDeleteAction::class,
                        GridFieldArchiveAction::class,
                    ])
                    ->addComponents(
                        GridFieldOrderableRows::create('SortOrder'),
                        GridFieldAddExistingSearchButton::create(),
                        GridFieldDeleteAction::create(true) // unlink, never delete the page
                    );
                $fields->addFieldToTab('Root.Main', Wrapper::create($grid)
                    ->setName('ServicesWrapper')
                    ->displayIf('Source')->isEqualTo('selected')->end());
            }

            $this->addLayoutGroup($fields, [
                DropdownField::create('Appearance', _t(__CLASS__ . '.Appearance', 'Show as'), [
                    'grid' => _t(__CLASS__ . '.Grid', 'Grid'),
                    'carousel' => _t(__CLASS__ . '.Carousel', 'Carousel (scrolls sideways)'),
                ]),
                // The same card options as the Card and Carousel blocks, applied to every card
                DropdownField::create('CardStyle', _t(__CLASS__ . '.CardStyle', 'Card style'), ElementCard::cardStyleOptions()),
                ...$this->cardDisplayFields(),
                Wrapper::create($this->columnsField(_t(__CLASS__ . '.Columns', 'Cards per row')))
                    ->setName('ColumnsWrapper')
                    ->displayIf('Appearance')->isEqualTo('grid')->end(),
                Wrapper::create(
                    FieldGroup::create(_t(__CLASS__ . '.PerView', 'Cards visible'), [
                        NumericField::create('PerViewSmall', _t(__CLASS__ . '.Phones', 'Phones'))->setScale(1),
                        NumericField::create('PerViewMedium', _t(__CLASS__ . '.Tablets', 'Tablets'))->setScale(1),
                        NumericField::create('PerViewLarge', _t(__CLASS__ . '.Desktops', 'Desktops'))->setScale(1),
                    ])->setName('PerView')->setDescription(_t(__CLASS__ . '.PerViewDescription', 'Fractions (e.g. 1.2) show part of the next card as a hint to scroll.'))
                )->setName('PerViewWrapper')->displayIf('Appearance')->isEqualTo('carousel')->end(),
                DropdownField::create('Gap', _t(__CLASS__ . '.Gap', 'Space between cards'), Style::spacingOptions()),
            ]);

            // Under Layout: the same Colour options as the Carousel, for every card
            $fields->removeByName(self::BACKGROUND_FIELD_NAMES);
            $this->addBackgroundGroup($fields, $this->cardColourFields());
            $fields->fieldByName('Root.Main.BlockBackground')?->setTitle(_t(__CLASS__ . '.ColourGroup', 'Colour'));

            $this->addSlideshowGroup($fields, $this->swiperFields([], [
                CheckboxField::create('CenteredSlides', _t(__CLASS__ . '.Centered', 'Centre the active card')),
                CheckboxField::create('FreeMode', _t(__CLASS__ . '.FreeMode', 'Free scrolling (no snapping)')),
            ]));
            $fields->fieldByName('Root.Main.BlockSlideshow')
                ?->setTitle(_t(__CLASS__ . '.SlideshowGroup', 'Slideshow (carousel only)'));
        });

        return $this->arrangeMainTab(parent::getCMSFields());
    }

    /**
     * True when the block renders as a carousel rather than a grid.
     */
    public function IsCarousel(): bool
    {
        return $this->Appearance === 'carousel';
    }

    /**
     * The published service pages to show, in display order.
     */
    public function getServiceList(): SS_List
    {
        return match ($this->Source) {
            'selected' => $this->Services()->sort('SortOrder'),
            'all' => ServicePage::get(),
            default => ServicePage::get()->filter('Featured', true),
        };
    }

    /** @return ArrayList<ServiceCard> The services as cards with this block's look */
    public function getServiceCards(): ArrayList
    {
        $cards = ArrayList::create();
        foreach ($this->getServiceList() as $page) {
            $cards->push(ServiceCard::create($page, $this));
        }

        return $cards;
    }

    /** Also the getter for the CardStyle field, so it must read the raw value */
    public function getCardStyle(): string
    {
        return $this->getField('CardStyle') ?: 'vertical';
    }

    /** CardDisplay: the block holds the settings for all its cards */
    protected function cardDisplaySource(): ?DataObject
    {
        return $this;
    }

    public function onBeforeWrite(): void
    {
        parent::onBeforeWrite();
        $this->OverlayOpacity = max(0, min(100, (int) $this->OverlayOpacity));
    }

    /** Grid classes: columns per screen size and the gap */
    public function getGridClass(): string
    {
        return 'grid ' . Style::gap($this->Gap) . ' ' . $this->columnClasses('grid');
    }

    /** Card titles sit one level below the block title (when it's shown) */
    public function getCardHeading(): string
    {
        $level = (int) substr($this->getHeadingLevel(), 1);
        if ($this->Title && $this->ShowTitle) {
            $level++;
        }

        return 'h' . min(6, max(2, $level));
    }

    public function getSwiperOptions(): array
    {
        $perView = fn ($value, $fallback) => max(1, round((float) ($value ?: $fallback), 1));
        $small = $perView($this->PerViewSmall, 1.2);
        $medium = $perView($this->PerViewMedium, 2);
        $large = $perView($this->PerViewLarge, 3);

        return $this->swiperBaseOptions($this->getServiceList()->count(), max($small, $medium, $large)) + [
            'spaceBetween' => Style::pixels($this->Gap),
            'slidesPerView' => $small,
            'breakpoints' => [
                640 => ['slidesPerView' => $medium],
                1024 => ['slidesPerView' => $large],
            ],
            'centeredSlides' => (bool) $this->CenteredSlides,
            'freeMode' => (bool) $this->FreeMode,
        ];
    }

    protected function swiperRecord(): DataObject
    {
        return $this;
    }

    public function getSummary(): string
    {
        $count = $this->getServiceList()->count();
        $label = match ($this->Source) {
            'selected' => _t(__CLASS__ . '.SummarySelected', '{count} chosen service(s)', ['count' => $count]),
            'all' => _t(__CLASS__ . '.SummaryAll', 'All services ({count})', ['count' => $count]),
            default => _t(__CLASS__ . '.SummaryFeatured', 'Featured services ({count})', ['count' => $count]),
        };

        return $label . ($this->IsCarousel() ? ' · ' . _t(__CLASS__ . '.Carousel', 'carousel') : '');
    }

    protected function provideBlockSchema(): array
    {
        $schema = parent::provideBlockSchema();
        $schema['content'] = $this->getSummary();

        return $schema;
    }
}

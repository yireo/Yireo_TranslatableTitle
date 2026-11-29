<?php declare(strict_types=1);

namespace Yireo\TranslatableTitle\Test\Integration;

use Magento\Framework\App\Cache\Type\Translate as TranslateCache;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\Phrase;
use Magento\Framework\Phrase\RendererInterface;
use Magento\Framework\TranslateInterface;
use Magento\Framework\View\LayoutInterface;
use Magento\Framework\View\Page\Config as PageConfig;
use Magento\Framework\View\Page\Title;
use Magento\Theme\Block\Html\Title as TitleBlock;
use Magento\Translation\Model\ResourceModel\StringUtils;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

/**
 * @magentoDbIsolation enabled
 */
class TitleTranslationTest extends TestCase
{
    private const TRANSLATIONS = [
        'TT Source Title' => 'TT Translated Title',
        'TT Chain Source' => 'TT Chain Middle',
        'TT Chain Middle' => 'TT Chain End',
    ];

    private ?RendererInterface $originalRenderer = null;

    protected function setUp(): void
    {
        $objectManager = ObjectManager::getInstance();
        $stringUtils = $objectManager->get(StringUtils::class);
        $this->assertInstanceOf(StringUtils::class, $stringUtils);
        foreach (self::TRANSLATIONS as $string => $translation) {
            $stringUtils->saveTranslate($string, $translation, 'en_US', 0);
        }

        $translate = $objectManager->get(TranslateInterface::class);
        $this->assertInstanceOf(TranslateInterface::class, $translate);
        $translate->setLocale('en_US');
        $translate->loadData('frontend', true);

        $this->originalRenderer = Phrase::getRenderer();
        $renderer = $objectManager->get(RendererInterface::class);
        $this->assertInstanceOf(RendererInterface::class, $renderer);
        Phrase::setRenderer($renderer);
    }

    protected function tearDown(): void
    {
        if ($this->originalRenderer instanceof RendererInterface) {
            Phrase::setRenderer($this->originalRenderer);
        }

        $translateCache = ObjectManager::getInstance()->get(TranslateCache::class);
        $this->assertInstanceOf(TranslateCache::class, $translateCache);
        $translateCache->clean();
    }

    /**
     * @magentoAppArea frontend
     */
    public function testPlainStringTitleIsTranslated(): void
    {
        $title = $this->createTitle();
        $title->set('TT Source Title');
        $this->assertSame('TT Translated Title', $title->get());
    }

    /**
     * @magentoAppArea frontend
     */
    public function testUnknownTitleIsLeftAsIs(): void
    {
        $title = $this->createTitle();
        $title->set('TT Unknown Title');
        $this->assertSame('TT Unknown Title', $title->get());
    }

    /**
     * @magentoAppArea frontend
     * @magentoConfigFixture current_store design/head/title_prefix Pre
     * @magentoConfigFixture current_store design/head/title_suffix Suf
     */
    public function testTranslatedTitleIncludesPrefixAndSuffix(): void
    {
        $title = $this->createTitle();
        $title->set('TT Source Title');
        $this->assertSame('Pre TT Translated Title Suf', $title->get());
    }

    /**
     * @magentoAppArea frontend
     */
    public function testPhraseTitleIsTranslatedOnce(): void
    {
        $title = $this->createTitle();
        // Title::set() is documented to accept a string only, while Magento core passes Phrase objects as well
        (new ReflectionMethod($title, 'set'))->invoke($title, new Phrase('TT Chain Source'));
        $this->assertSame('TT Chain Middle', $title->get());
    }

    /**
     * @magentoAppArea frontend
     */
    public function testPlainStringTitleIsTranslatedOnce(): void
    {
        $title = $this->createTitle();
        $title->set('TT Chain Source');
        $this->assertSame('TT Chain Middle', $title->get());
    }

    /**
     * @magentoAppArea frontend
     */
    public function testPageHeadingIsTranslatedOnce(): void
    {
        $this->getPageConfig()->getTitle()->set('TT Chain Source');
        $this->assertSame('TT Chain Middle', (string)$this->createTitleBlock()->getPageHeading());
    }

    /**
     * @magentoAppArea frontend
     * @magentoConfigFixture current_store design/header/translate_title 0
     */
    public function testPageHeadingIsNotTranslatedWhenDisabled(): void
    {
        $pageTitle = $this->getPageConfig()->getTitle();
        $pageTitle->set('TT Chain Source');
        $this->assertSame('TT Chain Source', (string)$this->createTitleBlock()->getPageHeading());
        $this->assertSame('TT Chain Middle', $pageTitle->get());
    }

    /**
     * @magentoAppArea adminhtml
     */
    public function testTitleIsNotTranslatedInAdminhtml(): void
    {
        $title = $this->createTitle();
        $title->set('TT Source Title');
        $this->assertSame('TT Source Title', $title->get());
    }

    private function createTitle(): Title
    {
        $title = ObjectManager::getInstance()->create(Title::class);
        $this->assertInstanceOf(Title::class, $title);

        return $title;
    }

    private function getPageConfig(): PageConfig
    {
        $pageConfig = ObjectManager::getInstance()->get(PageConfig::class);
        $this->assertInstanceOf(PageConfig::class, $pageConfig);

        return $pageConfig;
    }

    private function createTitleBlock(): TitleBlock
    {
        $layout = ObjectManager::getInstance()->get(LayoutInterface::class);
        $this->assertInstanceOf(LayoutInterface::class, $layout);
        $block = $layout->createBlock(TitleBlock::class);
        $this->assertInstanceOf(TitleBlock::class, $block);

        return $block;
    }
}

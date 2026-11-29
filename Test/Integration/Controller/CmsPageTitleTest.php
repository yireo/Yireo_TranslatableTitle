<?php declare(strict_types=1);

namespace Yireo\TranslatableTitle\Test\Integration\Controller;

use Magento\Cms\Test\Fixture\Page as PageFixture;
use Magento\Framework\App\Cache\Type\Translate as TranslateCache;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\DataObject;
use Magento\Framework\TranslateInterface;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\TestCase\AbstractController;
use Magento\Translation\Model\ResourceModel\StringUtils;

/**
 * @magentoAppArea frontend
 * @magentoDbIsolation enabled
 */
class CmsPageTitleTest extends AbstractController
{
    private const TRANSLATIONS = [
        'TT Source Title' => 'TT Translated Title',
        'TT Meta Source' => 'TT Meta Translated',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $stringUtils = $this->_objectManager->get(StringUtils::class);
        foreach (self::TRANSLATIONS as $string => $translation) {
            $stringUtils->saveTranslate($string, $translation, 'en_US', 0);
        }

        $this->cleanTranslateCache();

        $translate = $this->_objectManager->get(TranslateInterface::class);
        $translate->setLocale('en_US');
        $translate->loadData('frontend', true);
    }

    protected function tearDown(): void
    {
        $this->cleanTranslateCache();
        parent::tearDown();
    }

    #[DataFixture(PageFixture::class, ['title' => 'TT Source Title'], 'page')]
    public function testCmsPageTitleIsTranslated(): void
    {
        $this->dispatch('cms/page/view/page_id/' . $this->getPageId('page'));

        $body = $this->getResponseBody();
        $this->assertStringContainsString('<title>TT Translated Title</title>', $body);
    }

    #[DataFixture(
        PageFixture::class,
        ['title' => 'TT Plain Title', 'meta_title' => 'TT Meta Source'],
        'page'
    )]
    public function testCmsPageMetaTitleIsTranslated(): void
    {
        $this->dispatch('cms/page/view/page_id/' . $this->getPageId('page'));

        $body = $this->getResponseBody();
        $this->assertStringContainsString('<title>TT Meta Translated</title>', $body);
    }

    #[DataFixture(PageFixture::class, ['title' => 'TT Untranslated Title'], 'page')]
    public function testCmsPageTitleWithoutTranslationIsKept(): void
    {
        $this->dispatch('cms/page/view/page_id/' . $this->getPageId('page'));

        $body = $this->getResponseBody();
        $this->assertStringContainsString('<title>TT Untranslated Title</title>', $body);
    }

    private function getPageId(string $name): int
    {
        $page = DataFixtureStorageManager::getStorage()->get($name);
        $this->assertInstanceOf(DataObject::class, $page);

        return (int)$page->getId();
    }

    private function getResponseBody(): string
    {
        $response = $this->getResponse();
        $this->assertInstanceOf(HttpResponse::class, $response);

        return (string)$response->getBody();
    }

    private function cleanTranslateCache(): void
    {
        $this->_objectManager->get(TranslateCache::class)->clean();
    }
}

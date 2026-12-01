<?php declare(strict_types=1);

namespace Yireo\TranslatableTitle\Test\Integration\Controller;

use Magento\Framework\App\Cache\Type\Translate as TranslateCache;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\DataObject;
use Magento\Framework\TranslateInterface;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager;
use Magento\Translation\Model\ResourceModel\StringUtils;
use PHPUnit\Framework\TestCase;
use Yireo\TranslatableTitle\Test\Integration\Fixture\CmsPage as PageFixture;

/**
 * Dispatches like AbstractController, which is not autoloadable outside of the integration test framework
 *
 * @magentoAppArea frontend
 * @magentoAppIsolation enabled
 * @magentoDbIsolation enabled
 */
class CmsPageTitleTest extends TestCase
{
    private const TRANSLATIONS = [
        'TT Source Title' => 'TT Translated Title',
        'TT Meta Source' => 'TT Meta Translated',
    ];

    private ObjectManager $objectManager;

    protected function setUp(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $this->assertInstanceOf(ObjectManager::class, $objectManager);
        $this->objectManager = $objectManager;
        $this->objectManager->removeSharedInstance(ResponseInterface::class);
        $this->objectManager->removeSharedInstance(RequestInterface::class);

        $stringUtils = $this->objectManager->get(StringUtils::class);
        $this->assertInstanceOf(StringUtils::class, $stringUtils);
        foreach (self::TRANSLATIONS as $string => $translation) {
            $stringUtils->saveTranslate($string, $translation, 'en_US', 0);
        }

        $this->cleanTranslateCache();

        $translate = $this->objectManager->get(TranslateInterface::class);
        $this->assertInstanceOf(TranslateInterface::class, $translate);
        $translate->setLocale('en_US');
        $translate->loadData('frontend', true);
    }

    protected function tearDown(): void
    {
        $this->cleanTranslateCache();
    }

    #[DataFixture(PageFixture::class, ['title' => 'TT Source Title'], 'page')]
    public function testCmsPageTitleIsTranslated(): void
    {
        $body = $this->dispatch('cms/page/view/page_id/' . $this->getPageId('page'));
        $this->assertStringContainsString('<title>TT Translated Title</title>', $body);
    }

    #[DataFixture(
        PageFixture::class,
        ['title' => 'TT Plain Title', 'meta_title' => 'TT Meta Source'],
        'page'
    )]
    public function testCmsPageMetaTitleIsTranslated(): void
    {
        $body = $this->dispatch('cms/page/view/page_id/' . $this->getPageId('page'));
        $this->assertStringContainsString('<title>TT Meta Translated</title>', $body);
    }

    #[DataFixture(PageFixture::class, ['title' => 'TT Untranslated Title'], 'page')]
    public function testCmsPageTitleWithoutTranslationIsKept(): void
    {
        $body = $this->dispatch('cms/page/view/page_id/' . $this->getPageId('page'));
        $this->assertStringContainsString('<title>TT Untranslated Title</title>', $body);
    }

    private function dispatch(string $uri): string
    {
        $request = $this->objectManager->get(RequestInterface::class);
        $this->assertInstanceOf(HttpRequest::class, $request);
        $request->setDispatched(false);
        $request->setRequestUri($uri);
        Bootstrap::getInstance()->runApp();

        $response = $this->objectManager->get(ResponseInterface::class);
        $this->assertInstanceOf(HttpResponse::class, $response);

        return (string)$response->getBody();
    }

    private function getPageId(string $name): int
    {
        $page = DataFixtureStorageManager::getStorage()->get($name);
        $this->assertInstanceOf(DataObject::class, $page);

        return (int)$page->getId();
    }

    private function cleanTranslateCache(): void
    {
        $translateCache = $this->objectManager->get(TranslateCache::class);
        $this->assertInstanceOf(TranslateCache::class, $translateCache);
        $translateCache->clean();
    }
}

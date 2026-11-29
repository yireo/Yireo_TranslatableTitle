<?php declare(strict_types=1);

namespace Yireo\TranslatableTitleTestFixture\Setup\Patch\Data;

use Magento\Cms\Api\PageRepositoryInterface;
use Magento\Cms\Model\PageFactory;
use Magento\Cms\Model\ResourceModel\Page\CollectionFactory as PageCollectionFactory;
use Magento\Framework\Setup\Patch\DataPatchInterface;

class CreateTestPages implements DataPatchInterface
{
    private const PAGES = [
        'tt-test-page' => ['title' => 'TT Source Title', 'meta_title' => ''],
        'tt-meta-page' => ['title' => 'TT Meta Page', 'meta_title' => 'TT Meta Source'],
        'tt-untranslated-page' => ['title' => 'TT Untranslated Title', 'meta_title' => ''],
    ];

    public function __construct(
        private readonly PageFactory $pageFactory,
        private readonly PageRepositoryInterface $pageRepository,
        private readonly PageCollectionFactory $pageCollectionFactory
    ) {
    }

    public static function getDependencies(): array
    {
        return [];
    }

    public function getAliases(): array
    {
        return [];
    }

    public function apply(): self
    {
        foreach (self::PAGES as $identifier => $data) {
            $collection = $this->pageCollectionFactory->create();
            $collection->addFieldToFilter('identifier', $identifier);
            if ($collection->getSize() > 0) {
                continue;
            }

            $page = $this->pageFactory->create();
            $page->setIdentifier($identifier);
            $page->setTitle($data['title']);
            $page->setMetaTitle($data['meta_title']);
            $page->setPageLayout('1column');
            $page->setIsActive(true);
            $page->setStores([0]);
            $page->setContent('<p data-tt="content">' . $identifier . '</p>');
            $this->pageRepository->save($page);
        }

        return $this;
    }
}

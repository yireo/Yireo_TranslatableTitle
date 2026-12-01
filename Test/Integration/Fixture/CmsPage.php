<?php declare(strict_types=1);

namespace Yireo\TranslatableTitle\Test\Integration\Fixture;

use Magento\Cms\Api\Data\PageInterface;
use Magento\Cms\Api\PageRepositoryInterface;
use Magento\Cms\Model\Page;
use Magento\Cms\Model\PageFactory;
use Magento\Framework\DataObject;
use Magento\TestFramework\Fixture\Data\ProcessorInterface;
use Magento\TestFramework\Fixture\RevertibleDataFixtureInterface;

class CmsPage implements RevertibleDataFixtureInterface
{
    private const DEFAULT_DATA = [
        PageInterface::IDENTIFIER => 'page%uniqid%',
        PageInterface::TITLE => 'Page%uniqid%',
        PageInterface::PAGE_LAYOUT => '1column',
        PageInterface::CONTENT => 'PageContent%uniqid%',
        PageInterface::IS_ACTIVE => 1,
    ];

    public function __construct(
        private readonly ProcessorInterface $dataProcessor,
        private readonly PageFactory $pageFactory,
        private readonly PageRepositoryInterface $pageRepository
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public function apply(array $data = []): ?DataObject
    {
        $data = $this->dataProcessor->process($this, array_merge(self::DEFAULT_DATA, $data));
        $storeIds = $data['stores'] ?? [0];
        unset($data['stores']);

        $page = $this->pageFactory->create();
        $page->addData($data);
        $page->setData('stores', $storeIds);
        $this->pageRepository->save($page);

        return $page;
    }

    public function revert(DataObject $data): void
    {
        if ($data instanceof Page) {
            $this->pageRepository->delete($data);
        }
    }
}

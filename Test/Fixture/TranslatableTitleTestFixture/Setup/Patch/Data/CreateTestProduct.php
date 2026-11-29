<?php declare(strict_types=1);

namespace Yireo\TranslatableTitleTestFixture\Setup\Patch\Data;

use Magento\Catalog\Api\Data\ProductInterfaceFactory;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\Product\Type;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Framework\App\Area;
use Magento\Framework\App\State;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Store\Model\StoreManagerInterface;

class CreateTestProduct implements DataPatchInterface
{
    private const SKU = 'tt-test-product';

    public function __construct(
        private readonly ProductInterfaceFactory $productFactory,
        private readonly ProductRepositoryInterface $productRepository,
        private readonly StoreManagerInterface $storeManager,
        private readonly State $appState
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
        $this->appState->emulateAreaCode(Area::AREA_ADMINHTML, fn () => $this->createProduct());

        return $this;
    }

    private function createProduct(): void
    {
        try {
            $this->productRepository->get(self::SKU);
            return;
        } catch (NoSuchEntityException) {
        }

        $store = $this->storeManager->getDefaultStoreView();
        if ($store === null) {
            return;
        }

        /** @var Product $product */
        $product = $this->productFactory->create();
        $product->setTypeId(Type::TYPE_SIMPLE)
            ->setAttributeSetId($product->getDefaultAttributeSetId())
            ->setSku(self::SKU)
            ->setName('TT Chain Source')
            ->setUrlKey(self::SKU)
            ->setPrice(10)
            ->setWeight(1)
            ->setStatus(Status::STATUS_ENABLED)
            ->setVisibility(Visibility::VISIBILITY_BOTH)
            ->setWebsiteIds([(int)$store->getWebsiteId()])
            ->setStockData([
                'use_config_manage_stock' => 1,
                'qty' => 100,
                'is_in_stock' => 1,
            ]);

        $this->productRepository->save($product);
    }
}

<?php

namespace app\repositories;

use app\dto\product\ProductDto;
use app\entities\product\CategoryId;
use app\entities\product\Product;
use app\entities\product\ProductAutoPayFlag;
use app\entities\product\ProductDuration;
use app\entities\product\ProductId;
use app\entities\product\ProductIndividualSettingsArray;
use app\entities\product\ProductIsOnline;
use app\entities\product\ProductMarketName;
use app\entities\product\ProductMaxPeople;
use app\entities\product\ProductMessageFlag;
use app\entities\product\ProductName;
use app\entities\product\ProductOnlineName;
use app\entities\product\ProductOnlinePayFlag;
use app\entities\product\ProductOnlineScheduleFlag;
use app\entities\product\ProductPlannedSchedule;
use app\entities\product\ProductPrice;
use app\entities\product\ProductReceiptName;
use app\entities\product\ProductServiceName;
use Assert\AssertionFailedException;
use MongoDB\BSON\ObjectId;
use MongoDB\BSON\Regex;

class ProductRepository
{
    /** @var Hydrator */
    private $hydrator;

    public function __construct(Hydrator $hydrator)
    {
        $this->hydrator = $hydrator;
    }

    public function addProduct(Product $product): void
    {
        $collection = \Yii::$app->mongodb->getCollection('product');
        $collection->insert([
            '_id' => new ObjectId($product->getId()->getValue()),
            'categoryId' => new ObjectId($product->getCategoryId()->getValue()),
            'duration' => $product->getDuration()->getValue(),
            'maxPeople' => $product->getMaxPeople()->getValue(),
            'name' => $product->getName()->getValue(),
            'plannedSchedule' => $product->getPlannedSchedule()->getValue(),
            'price' => $product->getPrice()->getValue(),
            'settings' => ($product->getSettings() !== null) ? json_encode($product->getSettings()->getAll()) : null,
            'isOnline' => ($product->getProductIsOnline() === null || !$product->getProductIsOnline()->getValue())
                ? 0 : 1,
            'isOnlinePay' => ($product->getIsOnlinePay() === null || !$product->getIsOnlinePay()->getValue())
                ? 0 : 1,
            'isOnlineSchedule' => ($product->getIsOnlineSchedule() === null
                || !$product->getIsOnlineSchedule()->getValue()) ? 0 : 1,
            'isMessengeForRequest' => ($product->getIsMessengeForRequest() === null
                || !$product->getIsMessengeForRequest()->getValue()) ? 0 : 1,
            'isAvtoPayForAbonement' => ($product->getIsAvtoPayForAbonement() === null
                || !$product->getIsAvtoPayForAbonement()->getValue()) ? 0 : 1,
            'marketName' => $product->getMarketName() !== null ? $product->getMarketName()->getValue() : null,
            'onlineName' => $product->getOnlineName() !== null ? $product->getOnlineName()->getValue() : null,
            'serviceName' => $product->getServiceName() !== null ? $product->getServiceName()->getValue() : null,
            'receiptName' => $product->getReceiptName() !== null ? $product->getReceiptName()->getValue() : null,
        ]);
    }

    public function changeCategory(Product $product): void
    {
        $collection = \Yii::$app->mongodb->getCollection('product');
        $condition = ['_id' => new ObjectId($product->getId()->getValue())];
        $values = ['categoryId' => new ObjectId($product->getCategoryId()->getValue())];
        $collection->update($condition, $values);
    }

    public function changeDuration(Product $product): void
    {
        $collection = \Yii::$app->mongodb->getCollection('product');
        $condition = ['_id' => new ObjectId($product->getId()->getValue())];
        $values = ['duration' => $product->getDuration()->getValue()];
        $collection->update($condition, $values);
    }

    public function changeIsAvtoPayForAbonement(Product $product): void
    {
        $collection = \Yii::$app->mongodb->getCollection('product');
        $condition = ['_id' => new ObjectId($product->getId()->getValue())];
        $values = ['isAvtoPayForAbonement' => ($product->getIsAvtoPayForAbonement() === null
            || !$product->getIsAvtoPayForAbonement()->getValue()) ? 0 : 1];
        $collection->update($condition, $values);
    }

    public function changeIsMessengeForRequest(Product $product): void
    {
        $collection = \Yii::$app->mongodb->getCollection('product');
        $condition = ['_id' => new ObjectId($product->getId()->getValue())];
        $values = ['isMessengeForRequest' => ($product->getIsMessengeForRequest() === null
            || !$product->getIsMessengeForRequest()->getValue()) ? 0 : 1];
        $collection->update($condition, $values);
    }

    public function changeIsOnline(Product $product): void
    {
        $collection = \Yii::$app->mongodb->getCollection('product');
        $condition = ['_id' => new ObjectId($product->getId()->getValue())];
        $values = ['isOnline' => ($product->getProductIsOnline() === null || !$product->getProductIsOnline()->getValue())
            ? 0 : 1];
        $collection->update($condition, $values);
    }

    public function changeIsOnlinePay(Product $product): void
    {
        $collection = \Yii::$app->mongodb->getCollection('product');
        $condition = ['_id' => new ObjectId($product->getId()->getValue())];
        $values = ['isOnlinePay' => ($product->getIsOnlinePay() === null || !$product->getIsOnlinePay()->getValue())
            ? 0 : 1];
        $collection->update($condition, $values);
    }

    public function changeIsOnlineSchedule(Product $product): void
    {
        $collection = \Yii::$app->mongodb->getCollection('product');
        $condition = ['_id' => new ObjectId($product->getId()->getValue())];
        $values = ['isOnlineSchedule' => ($product->getIsOnlineSchedule() === null
            || !$product->getIsOnlineSchedule()->getValue()) ? 0 : 1];
        $collection->update($condition, $values);
    }

    public function changeMarketName(Product $product): void
    {
        $collection = \Yii::$app->mongodb->getCollection('product');
        $condition = ['_id' => new ObjectId($product->getId()->getValue())];
        $values = ['marketName' => $product->getMarketName() !== null ? $product->getMarketName()->getValue() : null];
        $collection->update($condition, $values);
    }

    public function changeMaxPeople(Product $product): void
    {
        $collection = \Yii::$app->mongodb->getCollection('product');
        $condition = ['_id' => new ObjectId($product->getId()->getValue())];
        $values = ['maxPeople' => $product->getMaxPeople()->getValue()];
        $collection->update($condition, $values);
    }

    public function changeName(Product $product): void
    {
        $collection = \Yii::$app->mongodb->getCollection('product');
        $condition = ['_id' => new ObjectId($product->getId()->getValue())];
        $values = ['name' => $product->getName()->getValue()];
        $collection->update($condition, $values);
    }

    public function changeOnlineName(Product $product): void
    {
        $collection = \Yii::$app->mongodb->getCollection('product');
        $condition = ['_id' => new ObjectId($product->getId()->getValue())];
        $values = ['onlineName' => $product->getOnlineName() !== null ? $product->getOnlineName()->getValue() : null];
        $collection->update($condition, $values);
    }

    public function changePlannedSchedule(Product $product): void
    {
        $collection = \Yii::$app->mongodb->getCollection('product');
        $condition = ['_id' => new ObjectId($product->getId()->getValue())];
        $values = ['plannedSchedule' => $product->getPlannedSchedule()->getValue()];
        $collection->update($condition, $values);
    }

    public function changePrice(Product $product): void
    {
        $collection = \Yii::$app->mongodb->getCollection('product');
        $condition = ['_id' => new ObjectId($product->getId()->getValue())];
        $values = ['price' => $product->getPrice()->getValue()];
        $collection->update($condition, $values);
    }

    public function changeReceiptName(Product $product): void
    {
        $collection = \Yii::$app->mongodb->getCollection('product');
        $condition = ['_id' => new ObjectId($product->getId()->getValue())];
        $values = ['receiptName' => $product->getReceiptName() !== null ? $product->getReceiptName()->getValue() : null];
        $collection->update($condition, $values);
    }

    public function changeServiceName(Product $product): void
    {
        $collection = \Yii::$app->mongodb->getCollection('product');
        $condition = ['_id' => new ObjectId($product->getId()->getValue())];
        $values = ['serviceName' => $product->getServiceName() !== null ? $product->getServiceName()->getValue() : null];
        $collection->update($condition, $values);
    }

    public function changeSettings(Product $product): void
    {
        $collection = \Yii::$app->mongodb->getCollection('product');
        $condition = ['_id' => new ObjectId($product->getId()->getValue())];
        $values = ['settings' => ($product->getSettings() !== null)
            ? json_encode($product->getSettings()->getAll()) : null];
        $collection->update($condition, $values);
    }

    /**
     * @throws AssertionFailedException
     * @throws \ReflectionException
     */
    public function getProduct(ProductId $id): Product
    {
        $collection = \Yii::$app->mongodb->getCollection('product');
        $product = $collection->findOne(['_id' => new ObjectId($id->getValue())]);

        if (!$product) {
            throw new NotFoundException('Product not found: _id: '.$id->getValue());
        }

        $dto = new ProductDto($product);

        return $this->hydrator->hydrate(Product::class, [
            'id' => new ProductId($dto->id),
            'categoryId' => new CategoryId($dto->categoryId),
            'duration' => new ProductDuration($dto->duration),
            'maxPeople' => new ProductMaxPeople($dto->maxPeople),
            'name' => new ProductName($dto->name),
            'plannedSchedule' => new ProductPlannedSchedule($dto->plannedSchedule === 1),
            'price' => new ProductPrice($dto->price),
            'settings' => ($dto->settings !== null) ? new ProductIndividualSettingsArray($dto->settings) : null,
            'online_registration' => new ProductIsOnline($dto->isOnline === 1),
            'isOnlinePay' => $dto->isOnlinePay !== null
                ? new ProductOnlinePayFlag($dto->isOnlinePay === 1) : null,
            'isOnlineSchedule' => $dto->isOnlineSchedule !== null
                ? new ProductOnlineScheduleFlag($dto->isOnlineSchedule === 1) : null,
            'isMessengeForRequest' => $dto->isMessengeForRequest !== null
                ? new ProductMessageFlag($dto->isMessengeForRequest === 1) : null,
            'isAvtoPayForAbonement' => $dto->isAvtoPayForAbonement !== null
                ? new ProductAutoPayFlag($dto->isAvtoPayForAbonement === 1) : null,
            'marketName' => $dto->marketName !== null ? new ProductMarketName($dto->marketName) : null,
            'onlineName' => $dto->onlineName !== null ? new ProductOnlineName($dto->onlineName) : null,
            'serviceName' => $dto->serviceName !== null ? new ProductServiceName($dto->serviceName) : null,
            'receiptName' => $dto->receiptName !== null ? new ProductReceiptName($dto->receiptName) : null,
        ]);
    }

    /**
     * @return array<Product>
     *
     * @throws AssertionFailedException
     * @throws \ReflectionException
     */
    public function getProductsByCategory(CategoryId $category): array
    {
        $collection = \Yii::$app->mongodb->getCollection('product');
        $list = $collection->find(['categoryId' => new ObjectId($category->getValue())])->toArray();

        $products = [];
        foreach ($list as $product) {
            $dto = new ProductDto($product);
            $products[] = $this->hydrator->hydrate(Product::class, [
                'id' => new ProductId($dto->id),
                'categoryId' => new CategoryId($dto->categoryId),
                'duration' => new ProductDuration($dto->duration),
                'maxPeople' => new ProductMaxPeople($dto->maxPeople),
                'name' => new ProductName($dto->name),
                'plannedSchedule' => new ProductPlannedSchedule($dto->plannedSchedule === 1),
                'price' => new ProductPrice($dto->price),
                'settings' => ($dto->settings !== null) ? new ProductIndividualSettingsArray($dto->settings) : null,
                'online_registration' => new ProductIsOnline($dto->isOnline === 1),
                'isOnlinePay' => $dto->isOnlinePay !== null
                    ? new ProductOnlinePayFlag($dto->isOnlinePay === 1) : null,
                'isOnlineSchedule' => $dto->isOnlineSchedule !== null
                    ? new ProductOnlineScheduleFlag($dto->isOnlineSchedule === 1) : null,
                'isMessengeForRequest' => $dto->isMessengeForRequest !== null
                    ? new ProductMessageFlag($dto->isMessengeForRequest === 1) : null,
                'isAvtoPayForAbonement' => $dto->isAvtoPayForAbonement !== null
                    ? new ProductAutoPayFlag($dto->isAvtoPayForAbonement === 1) : null,
                'marketName' => $dto->marketName !== null ? new ProductMarketName($dto->marketName) : null,
                'onlineName' => $dto->onlineName !== null ? new ProductOnlineName($dto->onlineName) : null,
                'serviceName' => $dto->serviceName !== null ? new ProductServiceName($dto->serviceName) : null,
                'receiptName' => $dto->receiptName !== null ? new ProductReceiptName($dto->receiptName) : null,
            ]);
        }

        return $products;
    }

    /**
     * @return array<Product>
     */
    public function getProductsByMatchName(ProductName $name): array
    {
        $collection = \Yii::$app->mongodb->getCollection('product');
        $list = $collection->aggregate([
            ['$match' => ['name' => new Regex($name->getValue(), 'i')]]
        ]);

        $products = [];
        foreach ($list as $product) {
            $dto = new ProductDto($product);
            $products[] = $this->hydrator->hydrate(Product::class, [
                'id' => new ProductId($dto->id),
                'categoryId' => new CategoryId($dto->categoryId),
                'duration' => new ProductDuration($dto->duration),
                'maxPeople' => new ProductMaxPeople($dto->maxPeople),
                'name' => new ProductName($dto->name),
                'plannedSchedule' => new ProductPlannedSchedule($dto->plannedSchedule === 1),
                'price' => new ProductPrice($dto->price),
                'settings' => ($dto->settings !== null) ? new ProductIndividualSettingsArray($dto->settings) : null,
                'online_registration' => new ProductIsOnline($dto->isOnline === 1),
                'isOnlinePay' => $dto->isOnlinePay !== null
                    ? new ProductOnlinePayFlag($dto->isOnlinePay === 1) : null,
                'isOnlineSchedule' => $dto->isOnlineSchedule !== null
                    ? new ProductOnlineScheduleFlag($dto->isOnlineSchedule === 1) : null,
                'isMessengeForRequest' => $dto->isMessengeForRequest !== null
                    ? new ProductMessageFlag($dto->isMessengeForRequest === 1) : null,
                'isAvtoPayForAbonement' => $dto->isAvtoPayForAbonement !== null
                    ? new ProductAutoPayFlag($dto->isAvtoPayForAbonement === 1) : null,
                'marketName' => $dto->marketName !== null ? new ProductMarketName($dto->marketName) : null,
                'onlineName' => $dto->onlineName !== null ? new ProductOnlineName($dto->onlineName) : null,
                'serviceName' => $dto->serviceName !== null ? new ProductServiceName($dto->serviceName) : null,
                'receiptName' => $dto->receiptName !== null ? new ProductReceiptName($dto->receiptName) : null,
            ]);
        }

        return $products;
    }

    public function nextProductId(): ProductId
    {
        return new ProductId((new ObjectId())->__toString());
    }

    public function remove(ProductId $id): void
    {
        $collection = \Yii::$app->mongodb->getCollection('product');
        $collection->remove(['_id' => new ObjectId($id->getValue())]);
    }

    /**
     * @return array<Product>
     *
     * @throws AssertionFailedException
     * @throws \ReflectionException
     */
    public function searchProductCategories(CategoryId $category, ?string $searchTerm = null): array
    {
        $collection = \Yii::$app->mongodb->getCollection('product');
        $filter = ['categoryId' => new ObjectId($category->getValue())];
        if ($searchTerm !== null && $searchTerm !== '') {
            $filter['name'] = [
                '$regex' => $searchTerm,
                '$options' => 'i'
            ];
        }
        $list = $collection->find($filter)->toArray();

        $products = [];
        foreach ($list as $product) {
            $dto = new ProductDto($product);
            $products[] = $this->hydrator->hydrate(Product::class, [
                'id' => new ProductId($dto->id),
                'categoryId' => new CategoryId($dto->categoryId),
                'duration' => new ProductDuration($dto->duration),
                'maxPeople' => new ProductMaxPeople($dto->maxPeople),
                'name' => new ProductName($dto->name),
                'plannedSchedule' => new ProductPlannedSchedule($dto->plannedSchedule === 1),
                'price' => new ProductPrice($dto->price),
                'settings' => ($dto->settings !== null) ? new ProductIndividualSettingsArray($dto->settings) : null,
                'online_registration' => new ProductIsOnline($dto->isOnline === 1),
                'isOnlinePay' => $dto->isOnlinePay !== null
                    ? new ProductOnlinePayFlag($dto->isOnlinePay === 1) : null,
                'isOnlineSchedule' => $dto->isOnlineSchedule !== null
                    ? new ProductOnlineScheduleFlag($dto->isOnlineSchedule === 1) : null,
                'isMessengeForRequest' => $dto->isMessengeForRequest !== null
                    ? new ProductMessageFlag($dto->isMessengeForRequest === 1) : null,
                'isAvtoPayForAbonement' => $dto->isAvtoPayForAbonement !== null
                    ? new ProductAutoPayFlag($dto->isAvtoPayForAbonement === 1) : null,
                'marketName' => $dto->marketName !== null ? new ProductMarketName($dto->marketName) : null,
                'onlineName' => $dto->onlineName !== null ? new ProductOnlineName($dto->onlineName) : null,
                'serviceName' => $dto->serviceName !== null ? new ProductServiceName($dto->serviceName) : null,
                'receiptName' => $dto->receiptName !== null ? new ProductReceiptName($dto->receiptName) : null,
            ]);
        }

        return $products;
    }
}

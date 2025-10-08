<?php

declare(strict_types=1);

namespace unit\repositories;

use app\entities\employee\EmployeeId;
use app\entities\product\CategoryId;
use app\entities\product\Product;
use app\entities\product\ProductAutoPayFlag;
use app\entities\product\ProductDuration;
use app\entities\product\ProductId;
use app\entities\product\ProductIndividualSettings;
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
use app\repositories\Hydrator;
use app\repositories\NotFoundException;
use app\repositories\ProductRepository;
use Codeception\Test\Unit;
use Faker\Factory;
use MongoDB\BSON\ObjectId;

/**
 * @internal
 *
 * @covers \app\repositories\ProductRepository
 */
class ProductRepositoryTest extends Unit
{
    /**
     * @var \UnitTester
     */
    protected $tester;

    public function testAddEmployeeToSettingsArray(): void
    {
        $faker = Factory::create('ru_RU');

        // Создаем исходный объект Product
        $product = new Product(
            new ProductId((new ObjectId())->__toString()),
            new CategoryId((new ObjectId())->__toString()),
            new ProductDuration(60),
            new ProductMaxPeople(5),
            new ProductName($faker->words(2, true)),
            new ProductPlannedSchedule(true),
            new ProductPrice(1000.0),
            new ProductIndividualSettingsArray([]),
            new ProductIsOnline(false),
            null,
            new ProductOnlinePayFlag(false),
            new ProductOnlineScheduleFlag(false),
            null,
            null,
            null,
            new ProductAutoPayFlag(false),
            new ProductMessageFlag(false),
        );

        // Создаем новый объект ProductIndividualSettings
        $item = new ProductIndividualSettings(
            new EmployeeId('employee-id-123'),
            $product->getDuration(),
            $product->getPrice()
        );

        // Создаем новый settings array и добавляем сотрудника
        $newSettings = new ProductIndividualSettingsArray([$item]);

        // Назначаем новые настройки продукту
        $product->setSettings($newSettings);

        // Проверяем, что настройки установлены
        $allSettings = $product->getSettings()->getAll();

        $this->assertIsArray($allSettings);
        $this->assertCount(1, $allSettings);

        $setting = $allSettings[0];
        $this->assertEquals('employee-id-123', $setting->getEmployeeId()->getValue());
        $this->assertEquals($product->getDuration()->getValue(), $setting->getDuration()->getValue());
        $this->assertEquals($product->getPrice()->getValue(), $setting->getPrice()->getValue());
    }

    public function testAddGetChangeRemoveAndSearchProduct(): void
    {
        $repository = new ProductRepository(new Hydrator());
        $faker = Factory::create('ru_RU');

        $productId = new ProductId($repository->nextProductId()->getValue());
        $categoryId = new CategoryId((new ObjectId())->__toString());
        $duration = new ProductDuration(60);
        $maxPeople = new ProductMaxPeople(5);
        $name = new ProductName($faker->words(3, true));
        $plannedSchedule = new ProductPlannedSchedule(true);
        $price = new ProductPrice(1000.00);
        $settings = new ProductIndividualSettingsArray([]);

        $product = new Product(
            $productId,
            $categoryId,
            $duration,
            $maxPeople,
            $name,
            $plannedSchedule,
            $price,
            $settings,
            new ProductIsOnline(false),
            null,
            new ProductOnlinePayFlag(false),
            new ProductOnlineScheduleFlag(false),
            null,
            null,
            null,
            new ProductAutoPayFlag(false),
            new ProductMessageFlag(false),
        );

        // Добавляем продукт
        $repository->addProduct($product);

        // Получаем продукт и проверяем
        $retrieved = $repository->getProduct($productId);
        $this->tester->assertInstanceOf(Product::class, $retrieved);
        $this->tester->assertEquals($name->getValue(), $retrieved->getName()->getValue());

        // Проверяем методы изменения
        $product->setName(new ProductName('New name'));
        $repository->changeName($product);
        $this->tester->assertEquals('New name', $repository->getProduct($productId)->getName()->getValue());

        $durationNew = new ProductDuration(90);
        $product->setDuration($durationNew);
        $repository->changeDuration($product);
        $this->tester->assertEquals(90, $repository->getProduct($productId)->getDuration()->getValue());

        $product->setMaxPeople(new ProductMaxPeople(10));
        $repository->changeMaxPeople($product);
        $this->tester->assertEquals(10, $repository->getProduct($productId)->getMaxPeople()->getValue());

        $product->setPlannedSchedule(new ProductPlannedSchedule(false));
        $repository->changePlannedSchedule($product);
        $this->tester->assertFalse($repository->getProduct($productId)->getPlannedSchedule()->getValue());

        $product->setPrice(new ProductPrice(2000.00));
        $repository->changePrice($product);
        $this->tester->assertEquals(2000, $repository->getProduct($productId)->getPrice()->getValue());

        $product->setProductIsOnline(new ProductIsOnline(true));
        $repository->changeIsOnline($product);
        $this->tester->assertTrue($repository->getProduct($productId)->getProductIsOnline()->getValue());

        $product->setIsOnlinePay(new ProductOnlinePayFlag(true));
        $repository->changeIsOnlinePay($product);
        $this->tester->assertTrue($repository->getProduct($productId)->getIsOnlinePay()->getValue());

        $product->setIsOnlineSchedule(new ProductOnlineScheduleFlag(true));
        $repository->changeIsOnlineSchedule($product);
        $this->tester->assertTrue($repository->getProduct($productId)->getIsOnlineSchedule()->getValue());

        $product->setIsMessengeForRequest(new ProductMessageFlag(true));
        $repository->changeIsMessengeForRequest($product);
        $this->tester->assertTrue($repository->getProduct($productId)->getIsMessengeForRequest()->getValue());

        $product->setIsAvtoPayForAbonement(new ProductAutoPayFlag(true));
        $repository->changeIsAvtoPayForAbonement($product);
        $this->tester->assertTrue($repository->getProduct($productId)->getIsAvtoPayForAbonement()->getValue());

        $product->setMarketName(new ProductMarketName('Market X'));
        $repository->changeMarketName($product);
        $this->tester->assertEquals('Market X', $repository->getProduct($productId)->getMarketName()->getValue());

        $product->setOnlineName(new ProductOnlineName('Online Y'));
        $repository->changeOnlineName($product);
        $this->tester->assertEquals('Online Y', $repository->getProduct($productId)->getOnlineName()->getValue());

        $product->setServiceName(new ProductServiceName('Service Z'));
        $repository->changeServiceName($product);
        $this->tester->assertEquals('Service Z', $repository->getProduct($productId)->getServiceName()->getValue());

        $product->setReceiptName(new ProductReceiptName('Receipt A'));
        $repository->changeReceiptName($product);
        $this->tester->assertEquals('Receipt A', $repository->getProduct($productId)->getReceiptName()->getValue());

        $product->setCategoryId(new CategoryId($catId = (new ObjectId())->__toString()));
        $repository->changeCategory($product);
        $this->tester->assertEquals($catId, $repository->getProduct($productId)->getCategoryId()->getValue());

        // Удаляем продукт
        $repository->remove($productId);

        // Проверка исключения при поиске удаленного
        $this->expectException(NotFoundException::class);
        $repository->getProduct($productId);
    }
}

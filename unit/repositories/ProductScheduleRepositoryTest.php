<?php

declare(strict_types=1);

namespace unit\repositories;

use app\entities\employee\EmployeeId;
use app\entities\order\OrderId;
use app\entities\product\ProductDiscount;
use app\entities\product\ProductId;
use app\entities\product\ProductMaxPeople;
use app\entities\product\ProductName;
use app\entities\product\ProductPlannedSchedule;
use app\entities\product\ProductPrice;
use app\entities\product\ProductQuantity;
use app\entities\product\ProductSchedule;
use app\repositories\Hydrator;
use app\repositories\ProductScheduleRepository;
use Codeception\Test\Unit;
use MongoDB\BSON\ObjectId;

/**
 * @internal
 *
 * @covers \app\repositories\ProductScheduleRepository
 */
class ProductScheduleRepositoryTest extends Unit
{
    /**
     * @var \UnitTester
     */
    protected $tester;

    public function testAddAndGetSchedules(): void
    {
        $repository = new ProductScheduleRepository(new Hydrator());

        $serviceId = new ProductId((new ObjectId())->__toString());
        $employeeId = new EmployeeId((new ObjectId())->__toString());
        $orderId = new OrderId((new ObjectId())->__toString());
        $startDateTime = new \DateTimeImmutable('2025-06-01 09:00');
        $endDateTime = new \DateTimeImmutable('2025-06-01 10:00');
        $name = new ProductName('Test Product ProductScheduleRepositoryTest');
        $status = new ProductPlannedSchedule(true);
        $price = new ProductPrice(150.95);
        $peopleCount = new ProductMaxPeople(5);
        $discount = new ProductDiscount(10);
        $quantity = new ProductQuantity(2);

        $schedule = new ProductSchedule(
            $serviceId,
            $employeeId,
            $orderId,
            $startDateTime,
            $endDateTime,
            $peopleCount,
            $name,
            $status,
            $price,
            $discount,
            $quantity
        );

        // Очистка перед тестом на всякий случай
        $repository->remove($schedule);

        // Добавляем расписание
        $repository->addSchedule($schedule);

        // Проверяем получение по serviceId
        $schedulesByService = $repository->getByServiceId($serviceId);
        $this->tester->assertIsArray($schedulesByService);
        $this->tester->assertNotEmpty($schedulesByService);
        $this->tester->assertInstanceOf(ProductSchedule::class, $schedulesByService[0]);
        $this->tester->assertEquals($serviceId->getValue(), $schedulesByService[0]->getServiceId()->getValue());

        // Проверяем получение по employeeId
        $schedulesByEmployee = $repository->getScheduleByEmployeeId($employeeId);
        $this->tester->assertIsArray($schedulesByEmployee);
        $this->tester->assertNotEmpty($schedulesByEmployee);
        $this->tester->assertInstanceOf(ProductSchedule::class, $schedulesByEmployee[0]);
        $this->tester->assertEquals($employeeId->getValue(), $schedulesByEmployee[0]->getEmployeeId()->getValue());

        // Проверяем получение по orderId
        $schedulesByOrder = $repository->getSchedulesByOrderId($orderId);
        $this->tester->assertIsArray($schedulesByOrder);
        $this->tester->assertNotEmpty($schedulesByOrder);
        $this->tester->assertInstanceOf(ProductSchedule::class, $schedulesByOrder[0]);
        $this->tester->assertEquals($orderId->getValue(), $schedulesByOrder[0]->getOrderId()->getValue());

        // Проверяем получение по периоду
        $slotStart = $startDateTime->modify('-1 hour');
        $slotEnd = $endDateTime->modify('+1 hour');
        $periodSchedules = $repository->getSchedulesByPeriodEmployee($employeeId, $slotStart, $slotEnd);
        $this->tester->assertIsArray($periodSchedules);
        $this->tester->assertNotEmpty($periodSchedules);

        // Проверяем получение по периоду с другим параметром
        $rangeSchedules = $repository->getSchedulesByStartDate($serviceId, $slotStart, $slotEnd);
        $this->tester->assertIsArray($rangeSchedules);
        $this->tester->assertNotEmpty($rangeSchedules);

        // Удаляем добавленное расписание
        $repository->remove($schedule);

        // Проверяем, что после удаления нет расписаний для этого периода
        $emptySchedules = $repository->getSchedulesByPeriodEmployee($employeeId, $slotStart, $slotEnd);
        $this->tester->assertIsArray($emptySchedules);
        $this->tester->assertEmpty($emptySchedules);
    }

    public function testRemoveByOrderId(): void
    {
        $repository = new ProductScheduleRepository(new Hydrator());

        $orderId = new OrderId((new ObjectId())->__toString());
        // Добавим расписание для удаления по orderId
        $schedule = new ProductSchedule(
            new ProductId((new ObjectId())->__toString()),
            new EmployeeId((new ObjectId())->__toString()),
            $orderId,
            new \DateTimeImmutable('2025-06-01 12:00'),
            new \DateTimeImmutable('2025-06-01 13:00'),
            new ProductMaxPeople(3),
            new ProductName('Schedule to be deleted'),
            new ProductPlannedSchedule(true),
            new ProductPrice(20.00),
            new ProductDiscount(0),
            new ProductQuantity(1)
        );

        $repository->addSchedule($schedule);

        // Удаляем по orderId
        $repository->removeByOrderId($orderId);

        // Проверяем что расписания больше нет по orderId
        $schedules = $repository->getSchedulesByOrderId($orderId);
        $this->tester->assertEmpty($schedules);
    }
}

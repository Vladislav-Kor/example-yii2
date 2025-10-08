<?php

namespace app\services;

// Подключение необходимых классов
use app\entities\employee\EmployeeId;
use app\entities\order\OrderId;
use app\entities\product\Product;
use app\entities\product\ProductDiscount;
use app\entities\product\ProductId;
use app\entities\product\ProductMaxPeople;
use app\entities\product\ProductPrice;
use app\entities\product\ProductQuantity;
use app\entities\product\ProductSchedule;
use app\repositories\NotDateException;
use app\repositories\ProductScheduleRepository;

class ServiceScheduleManager
{
    // Репозиторий для работы с записями расписания
    private ProductScheduleRepository $repository;

    public function __construct(
        ProductScheduleRepository $repository // Инициализация репозитория
    ) {
        $this->repository = $repository; // Сохранение репозитория в свойство класса
    }

    /**
     * Добавляет запись пользователя на услугу к мастеру.
     *
     * @param OrderId|string            $orderId       Id заявки
     * @param Product                   $service       Услуга, которую заказал гость
     * @param \DateTimeImmutable|string $startDateTime Начало старта выполнения услуги
     * @param int|ProductMaxPeople      $peopleCount   Количество записавшихся людей этим гостем
     * @param EmployeeId|string         $employeeId    Id сотрудника выполняющий услугу
     * @param \DateTimeImmutable|string $endTimestamp
     * @param int|ProductQuantity       $count
     * @param float|ProductPrice        $price
     * @param int|ProductDiscount       $discount
     */
    public function addServiceToSchedule(
        $employeeId,
        $orderId,
        Product $service,
        $startDateTime,
        $endTimestamp,
        $peopleCount,
        $count,
        $price,
        $discount
    ): ProductSchedule {
        // Проверка, является ли $startDateTime экземпляром DateTimeImmutable
        if (!$startDateTime instanceof \DateTimeImmutable) {
            $startDateTime = new \DateTimeImmutable($startDateTime);
        }
        // Проверка, является ли $endTimestamp экземпляром DateTimeImmutable
        if (!$endTimestamp instanceof \DateTimeImmutable) {
            $endTimestamp = new \DateTimeImmutable($endTimestamp);
        }
        // Проверка, является ли $peopleCount экземпляром ProductMaxPeople
        if (!$peopleCount instanceof ProductMaxPeople) {
            $peopleCount = new ProductMaxPeople($peopleCount);
        }
        // Проверка, является ли $employeeId экземпляром EmployeeId
        if (!$employeeId instanceof EmployeeId) {
            $employeeId = new EmployeeId($employeeId);
        }
        // Проверка, является ли $orderId экземпляром OrderId
        if (!$orderId instanceof OrderId) {
            $orderId = new OrderId($orderId);
        }
        if (!$count instanceof ProductQuantity) {
            $count = new ProductQuantity($count);
        }
        if (!$discount instanceof ProductDiscount) {
            $discount = new ProductDiscount($discount);
        }
        if (!$price instanceof ProductPrice) {
            $price = new ProductPrice($price);
        }
        // Получение существующих расписаний для данного сотрудника
        $existingSchedules = $this->getSchedulesByPeriodEmployee(
            $employeeId,
            $startDateTime->format('Y-m-d H:i'),
            $endTimestamp->format('Y-m-d H:i')
        );
        if (!empty($existingSchedules) && !$service->getPlannedSchedule()->getValue()) {
            foreach ($existingSchedules as $key) {
                if ($key->getOrderId()->getValue() !== $orderId->getValue()) {
                    throw new NotDateException('У сотрудника уже занято время другой услугой');
                }
            }
        }
        // Проверка, не превышает ли количество людей максимальное количество для груповой услуги(экскурсии)
        if ($service->getPlannedSchedule()->getValue() && $peopleCount->getValue() > $service->getMaxPeople()->getValue()) {
            throw new \InvalidArgumentException('Превышено максимальное кол-во человек для услуги');
        }
        // Создание нового расписания
        $schedule = new ProductSchedule(
            $service->getId(), // ID услуги
            $employeeId, // ID сотрудника
            $orderId, // ID заявки
            $startDateTime, // Время начала
            $endTimestamp, // Время окончания
            $peopleCount, // Количество людей
            $service->getName(),
            $service->getPlannedSchedule(), // Плановое расписание услуги? true/false
            $price,
            $discount,
            $count
        );
        // Добавление нового расписания в репозиторий
        $this->repository->addSchedule($schedule);

        // Возвращение созданное расписания
        return $schedule;
    }

    /**
     * Получить плановое расписание по ID услуги.
     *
     * @param ProductId|string $id
     *
     * @return array<ProductSchedule>
     */
    public function getScheduleByProduct($id): array
    {
        // Проверка, является ли $id экземпляром ProductId
        if (!$id instanceof ProductId) {
            $id = new ProductId($id); // Преобразование в ProductId
        }

        // Получение расписания по ID услуги из репозитория
        return $this->repository->getByServiceId($id);
    }

    /**
     * Получить плановые расписания по сотруднику.
     *
     * @param EmployeeId|string $id
     *
     * @return array<ProductSchedule>
     */
    public function getSchedulesByEmployee($id): array
    {
        // Проверка, является ли $id экземпляром EmployeeId
        if (!$id instanceof EmployeeId) {
            $id = new EmployeeId($id); // Преобразование в EmployeeId
        }

        // Получение расписаний по ID сотрудника из репозитория
        return $this->repository->getScheduleByEmployeeId($id);
    }

    /**
     * @param OrderId $orderId
     *
     * @return array<ProductSchedule>
     */
    public function getSchedulesByOrderId($orderId): array
    {
        // Проверка, является ли $orderId экземпляром OrderId
        if (!$orderId instanceof OrderId) {
            $orderId = new OrderId($orderId); // Преобразование в OrderId
        }

        // Получение расписаний по ID сотрудника из репозитория
        return $this->repository->getSchedulesByOrderId($orderId);
    }

    /**
     * @param EmployeeId|int            $id
     * @param \DateTimeImmutable|string $slotStart
     * @param \DateTimeImmutable|string $slotEnd
     *
     * @return array<ProductSchedule>
     */
    public function getSchedulesByPeriodEmployee($id, $slotStart, $slotEnd): array
    {
        // Проверка, является ли $id экземпляром EmployeeId
        if (!$id instanceof EmployeeId) {
            $id = new EmployeeId($id); // Преобразование в EmployeeId
        }
        // Проверка, является ли $slotStart экземпляром DateTimeImmutable
        if (!$slotStart instanceof \DateTimeImmutable) {
            $slotStart = new \DateTimeImmutable($slotStart); // Преобразование в DateTimeImmutable
        }

        // Проверка, является ли $slotEnd экземпляром DateTimeImmutable
        if (!$slotEnd instanceof \DateTimeImmutable) {
            $slotEnd = new \DateTimeImmutable($slotEnd); // Преобразование в DateTimeImmutable
        }

        // Получение расписаний по ID сотрудника из репозитория
        return $this->repository->getSchedulesByPeriodEmployee($id, $slotStart, $slotEnd);
    }

    /**
     * @param ProductId          $id
     * @param \DateTimeImmutable $slotStart
     * @param \DateTimeImmutable $slotEnd
     *
     * @return array<ProductSchedule>
     */
    public function getSchedulesByStartDate($id, $slotStart, $slotEnd): array
    {
        // Проверка, является ли $id экземпляром ProductId
        if (!$id instanceof ProductId) {
            $id = new ProductId($id); // Преобразование в EmployeeId
        }

        // Проверка, является ли $slotStart экземпляром DateTimeImmutable
        if (!$slotStart instanceof \DateTimeImmutable) {
            $slotStart = new \DateTimeImmutable($slotStart); // Преобразование в DateTimeImmutable
        }

        // Проверка, является ли $slotEnd экземпляром DateTimeImmutable
        if (!$slotEnd instanceof \DateTimeImmutable) {
            $slotEnd = new \DateTimeImmutable($slotEnd); // Преобразование в DateTimeImmutable
        }

        // Получение расписаний по ID сотрудника из репозитория
        return $this->repository->getSchedulesByStartDate($id, $slotStart, $slotEnd);
    }

    /**
     * Удалить плановое расписание по ID услуги.
     */
    public function remove(ProductSchedule $param): void
    {
        // Удаление расписания через репозиторий
        $this->repository->remove($param);
    }

    /**
     * Удалить плановое расписание по ID услуги.
     */
    public function removeByOrderId(OrderId $param): void
    {
        // Удаление расписания через репозиторий
        $this->repository->removeByOrderId($param);
    }
}

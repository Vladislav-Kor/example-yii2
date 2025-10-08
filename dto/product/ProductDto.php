<?php

declare(strict_types=1);

namespace app\dto\product;

use app\entities\employee\EmployeeId;
use app\entities\product\ProductDuration;
use app\entities\product\ProductIndividualSettings;
use app\entities\product\ProductPrice;
use MongoDB\BSON\ObjectId;

class ProductDto
{
    /** @var float|null */
    public $basePrice;

    /** @var string|null */
    public $categoryId;

    /** @var int|null */
    public $duration;

    /** @var string|null */
    public $id;

    /** @var int|null */
    public $isAvtoPayForAbonement = 0;

    /** @var int|null */
    public $isMessengeForRequest = 0;

    /** @var int|null */
    public $isOnline;

    /** @var int|null */
    public $isOnlinePay;

    /** @var int|null */
    public $isOnlineSchedule;

    /** @var string|null */
    public $marketName;

    /** @var int|null */
    public $maxPeople;

    /** @var string|null */
    public $name;

    /** @var string|null */
    public $onlineName;

    /** @var int|null */
    public $plannedSchedule;

    /** @var float|null */
    public $price;

    /** @var string|null */
    public $receiptName;

    /** @var string|null */
    public $serviceName;

    /** @var array */
    public $settings;

    /**
     * Загружает данные из массива в DTO.
     *
     * @param array $data
     */
    public function __construct($data = null)
    {
        $this->settings = [];
        if (is_array($data)) {
            if (isset($data['settings'])) {
                // Преобразуем settings в массив, если это не массив
                if (!is_array($data['settings'])) {
                    $data['settings'] = json_decode($data['settings'], true);
                }

                // Используем array_map для более компактного и декларативного преобразования
                $this->settings = array_map(function ($item) {
                    // Если элемент — массив, создаем DTO и объект ProductIndividualSettings
                    if (is_array($item)) {
                        $dto = new SettingsDto($item);

                        return new ProductIndividualSettings(
                            new EmployeeId($dto->id),
                            new ProductDuration($dto->duration),
                            new ProductPrice($dto->price)
                        );
                    }

                    // В случае, если $item уже объект или другой тип, можно вернуть null или обработать иначе
                    return null;
                }, $data['settings']);

                // Убираем null-значения из результата (если были)
                $this->settings = array_filter($this->settings);
            }
            if (isset($data['_id'])) {
                if ($data['_id'] instanceof ObjectId) {
                    $this->id = $data['_id']->__toString();
                } else {
                    $this->id = $data['_id'];
                }
            } elseif (isset($data['id'])) {
                $this->id = $data['id'];
            }
            if (isset($data['categoryId'])) {
                if ($data['categoryId'] instanceof ObjectId) {
                    $this->categoryId = $data['categoryId']->__toString();
                } else {
                    $this->categoryId = $data['categoryId'];
                }
            }
            if (isset($data['duration'])) {
                $this->duration = (int) $data['duration'];
            }
            if (isset($data['maxPeople'])) {
                $this->maxPeople = (int) $data['maxPeople'];
            }
            if (isset($data['name'])) {
                $this->name = (string) $data['name'];
            }
            if (isset($data['plannedSchedule'])) {
                $this->plannedSchedule = $data['plannedSchedule'];
            }
            if (isset($data['isOnline'])) {
                $this->isOnline = (int) $data['isOnline'];
            }
            if (isset($data['price'])) {
                $this->price = (float) $data['price'];
            }
            if (isset($data['basePrice'])) {
                $this->basePrice = $data['basePrice'];
            }
            if (isset($data['isOnlinePay'])) {
                $this->isOnlinePay = $data['isOnlinePay'];
            }
            if (isset($data['isOlinePay'])) {
                $this->isOnlinePay = $data['isOlinePay'];
            }
            if (isset($data['isOnlineSchedule'])) {
                $this->isOnlineSchedule = $data['isOnlineSchedule'];
            }
            if (isset($data['isOlineSchedule'])) {
                $this->isOnlineSchedule = $data['isOlineSchedule'];
            }
            if (isset($data['isMessengeForRequest'])) {
                $this->isMessengeForRequest = $data['isMessengeForRequest'];
            }
            if (isset($data['isMessengeForReqvest'])) {
                $this->isMessengeForRequest = $data['isMessengeForReqvest'];
            }
            if (isset($data['isAvtoPayForAbonement'])) {
                $this->isAvtoPayForAbonement = $data['isAvtoPayForAbonement'];
            }
            if (isset($data['isAvtoPayForAboniment'])) {
                $this->isAvtoPayForAbonement = $data['isAvtoPayForAboniment'];
            }
            if (isset($data['marketName'])) {
                $this->marketName = trim($data['marketName']) === '' ? null : $data['marketName'];
            }
            if (isset($data['onlineName'])) {
                $this->onlineName = trim($data['onlineName']) === '' ? null : $data['onlineName'];
            }
            if (isset($data['serviceName'])) {
                $this->serviceName = trim($data['serviceName']) === '' ? null : $data['serviceName'];
            }
            if (isset($data['receiptName'])) {
                $this->receiptName = trim($data['receiptName']) === '' ? null : $data['receiptName'];
            }
        }
    }
}

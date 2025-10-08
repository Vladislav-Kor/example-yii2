<?php

declare(strict_types=1);

namespace app\dto\employee;

use app\entities\employee\EmployeeBreakPeriod;
use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;

class EmployeeSchedulesDto
{
    /** @var EmployeeBreakPeriod[] */
    public array $breaks = [];

    /** @var string */
    public $endDateTime;

    /** @var string */
    public $id;

    /** @var string */
    public $organizationId;

    /** @var string */
    public $startDateTime;

    /** @var string */
    public $status = 'workday';

    /**
     * @param array $data
     *
     * @throws \Exception
     */
    public function __construct($data = null)
    {
        if (is_array($data)) {
            if (isset($data['organizationId'])) {
                if ($data['organizationId'] instanceof ObjectId) {
                    $this->organizationId = $data['organizationId']->__toString();
                } else {
                    $this->organizationId = $data['organizationId'];
                }
            }
            if (isset($data['employee_id'])) {
                if ($data['employee_id'] instanceof ObjectId) {
                    $this->id = $data['employee_id']->__toString();
                } else {
                    $this->id = $data['employee_id'];
                }
            }
            if (isset($data['start_datetime'])) {
                if ($data['start_datetime'] instanceof UTCDateTime) {
                    $this->startDateTime = $data['start_datetime']->toDateTime()->format('Y-m-d H:i');
                } else {
                    $this->startDateTime = $data['start_datetime'];
                }
            }
            if (isset($data['end_datetime'])) {
                if ($data['end_datetime'] instanceof UTCDateTime) {
                    $this->endDateTime = $data['end_datetime']->toDateTime()->format('Y-m-d H:i');
                } else {
                    $this->endDateTime = $data['end_datetime'];
                }
            }

            if (isset($data['status'])) {
                $this->status = $data['status'];
            }
            // Обработка поля breaks
            if (isset($data['breaks']) && is_array($data['breaks'])) {
                foreach ($data['breaks'] as $breaksItem) {
                    // Ожидаем, что $breaksItem — массив с ключами startDateTime и endDateTime
                    $dto = new BreakDto($breaksItem);
                    $this->breaks[] = new EmployeeBreakPeriod(
                        new \DateTimeImmutable($dto->startDateTime),
                        new \DateTimeImmutable($dto->endDateTime)
                    );
                }
            }
        }
    }
}

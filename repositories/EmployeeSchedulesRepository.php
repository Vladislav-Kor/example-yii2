<?php

namespace app\repositories;

use app\dto\employee\EmployeeSchedulesDto;
use app\entities\employee\EmployeeId;
use app\entities\employee\EmployeeSchedules;
use app\entities\employee\EmployeeSchedulesStatus;
use app\entities\organization\OrganizationId;
use Assert\AssertionFailedException;
use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;
use yii\mongodb\Query;

class EmployeeSchedulesRepository
{
    /** @var Hydrator */
    private $hydrator;

    public function __construct(Hydrator $hydrator)
    {
        $this->hydrator = $hydrator;
    }

    public function addSchedule(EmployeeSchedules $schedule): void
    {
        $collection = \Yii::$app->mongodb->getCollection('employee_schedule');
        $collection->insert([
            'breaks' => json_encode($schedule->getBreaks()),
            'employee_id' => new ObjectId($schedule->getId()->getValue()),
            'end_datetime' => new UTCDateTime($schedule->getEndDateTime()->format('Uv')),
            'start_datetime' => new UTCDateTime($schedule->getStartDateTime()->format('Uv')),
            'organizationId' => new ObjectId($schedule->getOrganizationId()->getValue()),
            'status' => $schedule->getStatus()->getValue(),
        ]);
    }

    /**
     * @return array<EmployeeSchedules>
     *
     * @throws \Exception
     */
    public function getByEmployeeId(EmployeeId $emploeeId): array
    {
        $collection = \Yii::$app->mongodb->getCollection('employee_schedule');
        $list = $collection->find(['employee_id' => new ObjectId($emploeeId->getValue())])->toArray();

        $schedules = [];
        foreach ($list as $item) {
            $dto = new EmployeeSchedulesDto($item);
            $schedules[] = $this->hydrator->hydrate(EmployeeSchedules::class, [
                'id' => new EmployeeId($dto->id),
                'startDateTime' => new \DateTimeImmutable($dto->startDateTime),
                'endDateTime' => new \DateTimeImmutable($dto->endDateTime),
                'organizationId' => new OrganizationId($dto->organizationId),
                'status' => new EmployeeSchedulesStatus($dto->status),

                'breaks' => $dto->breaks,
            ]);
        }

        return $schedules;
    }

    public function getEmployeeScheduleByOrgForDay(\DateTimeImmutable $start_datetime, \DateTimeImmutable $end_datetime, EmployeeId $employeeId, OrganizationId $organizationId): array
    {
        $collection = \Yii::$app->mongodb->getCollection('employee_schedule');

        $list = $collection->find([
            'employee_id' => new ObjectId($employeeId->getValue()),
            'organizationId' => new ObjectId($organizationId->getValue()),
            'start_datetime' => ['$lt' => new UTCDateTime($end_datetime->format('Uv'))],
            'end_datetime' => ['$gt' => new UTCDateTime($start_datetime->format('Uv'))],
        ]);

        $schedules = [];
        foreach ($list as $item) {
            $dto = new EmployeeSchedulesDto($item);
            $schedules[] = $this->hydrator->hydrate(EmployeeSchedules::class, [
                'id' => new EmployeeId($dto->id),
                'startDateTime' => new \DateTimeImmutable($dto->startDateTime),
                'endDateTime' => new \DateTimeImmutable($dto->endDateTime),
                'organizationId' => new OrganizationId($dto->organizationId),
                'status' => new EmployeeSchedulesStatus($dto->status),

                'breaks' => $dto->breaks,
            ]);
        }

        if (empty($schedules)) {
            throw new NotFoundException('Данное время находится за рамками расписания');
        }

        return $schedules;
    }

    public function getLastSchedulesByOrgId(OrganizationId $organizationId, EmployeeId $employeeId): EmployeeSchedules
    {
        $query = (new Query())
            ->from('employee_schedule')
            ->where([
                'organizationId' => new ObjectId($organizationId->getValue()),
                'employee_id' => new ObjectId($employeeId->getValue())
            ])
            ->orderBy(['start_datetime' => SORT_DESC])
            ->limit(1)
        ;

        $item = $query->one();
        if (!$item) {
            throw new NotFoundException('Schedules not found');
        }
        // $schedules = [];
        // foreach ($list as $item) {
        $dto = new EmployeeSchedulesDto($item);

        // $schedules[] =
        return $this->hydrator->hydrate(EmployeeSchedules::class, [
            'id' => new EmployeeId($dto->id),
            'startDateTime' => new \DateTimeImmutable($dto->startDateTime),
            'endDateTime' => new \DateTimeImmutable($dto->endDateTime),
            'organizationId' => new OrganizationId($dto->organizationId),
            'status' => new EmployeeSchedulesStatus($dto->status),

            'breaks' => $dto->breaks,
        ]);
        // }

        // return $schedules[0];
    }

    /**
     * @throws \ReflectionException
     * @throws AssertionFailedException
     */
    public function getSchedulesByDay(\DateTimeImmutable $start_datetime, \DateTimeImmutable $end_datetime, EmployeeId $employeeId, OrganizationId $orgId): array
    {
        $collection = \Yii::$app->mongodb->getCollection('employee_schedule');

        $list = $collection->find([
            'employee_id' => new ObjectId($employeeId->getValue()),
            'start_datetime' => ['$gte' => new UTCDateTime($start_datetime->format('Uv'))],
            'end_datetime' => ['$lte' => new UTCDateTime($end_datetime->format('Uv'))],
            'organizationId' => new ObjectId($orgId->getValue())
        ]);

        $schedules = [];
        foreach ($list as $item) {
            $dto = new EmployeeSchedulesDto($item);
            $schedules[] = $this->hydrator->hydrate(EmployeeSchedules::class, [
                'id' => new EmployeeId($dto->id),
                'startDateTime' => new \DateTimeImmutable($dto->startDateTime),
                'endDateTime' => new \DateTimeImmutable($dto->endDateTime),
                'organizationId' => new OrganizationId($dto->organizationId),
                'status' => new EmployeeSchedulesStatus($dto->status),

                'breaks' => $dto->breaks,
            ]);
        }

        return $schedules;
    }

    public function getSchedulesByDayAndTime(\DateTimeImmutable $start_datetime, \DateTimeImmutable $end_datetime, EmployeeId $employeeId): EmployeeSchedules
    {
        $collection = \Yii::$app->mongodb->getCollection('employee_schedule');

        $item = $collection->findOne([
            'employee_id' => new ObjectId($employeeId->getValue()),
            'start_datetime' => new UTCDateTime($start_datetime->format('Uv')),
            'end_datetime' => new UTCDateTime($end_datetime->format('Uv')),
        ]);

        $dto = new EmployeeSchedulesDto($item);

        return $this->hydrator->hydrate(EmployeeSchedules::class, [
            'id' => new EmployeeId($dto->id),
            'startDateTime' => new \DateTimeImmutable($dto->startDateTime),
            'endDateTime' => new \DateTimeImmutable($dto->endDateTime),
            'organizationId' => new OrganizationId($dto->organizationId),
            'status' => new EmployeeSchedulesStatus($dto->status),

            'breaks' => $dto->breaks,
        ]);
    }

    public function getSchedulesByOrganizationId(OrganizationId $organizationId, \DateTimeImmutable $start_datetime, \DateTimeImmutable $end_datetime): array
    {
        $collection = \Yii::$app->mongodb->getCollection('employee_schedule');
        $list = $collection->find([
            'organizationId' => new ObjectId($organizationId->getValue()),
            'start_datetime' => ['$gte' => new UTCDateTime($start_datetime->format('Uv'))],
            'end_datetime' => ['$lte' => new UTCDateTime($end_datetime->format('Uv'))],
            // 'status' => EmployeeSchedulesStatus::STATUS_WORKDAY
        ])->toArray();

        $schedules = [];
        foreach ($list as $item) {
            $dto = new EmployeeSchedulesDto($item);
            $schedules[] = $this->hydrator->hydrate(EmployeeSchedules::class, [
                'id' => new EmployeeId($dto->id),
                'startDateTime' => new \DateTimeImmutable($dto->startDateTime),
                'endDateTime' => new \DateTimeImmutable($dto->endDateTime),
                'organizationId' => new OrganizationId($dto->organizationId),
                'status' => new EmployeeSchedulesStatus($dto->status),
                'breaks' => $dto->breaks,
            ]);
        }

        return $schedules;
    }

    public function getSchedulesByStartDayEmployee(\DateTimeImmutable $start_datetime,  EmployeeId $employeeId): array
    {
        $collection = \Yii::$app->mongodb->getCollection('employee_schedule');

        $list = $collection->find([
            'employee_id' => new ObjectId($employeeId->getValue()),
            'start_datetime' => ['$gte' => new UTCDateTime($start_datetime->format('Uv'))],
        ]);

        $schedules = [];
        foreach ($list as $item) {
            $dto = new EmployeeSchedulesDto($item);
            $schedules[] = $this->hydrator->hydrate(EmployeeSchedules::class, [
                'id' => new EmployeeId($dto->id),
                'startDateTime' => new \DateTimeImmutable($dto->startDateTime),
                'endDateTime' => new \DateTimeImmutable($dto->endDateTime),
                'organizationId' => new OrganizationId($dto->organizationId),
                'status' => new EmployeeSchedulesStatus($dto->status),

                'breaks' => $dto->breaks,
            ]);
        }

        return $schedules;
    }

    public function remove(EmployeeSchedules $schedule): void
    {
        $collection = \Yii::$app->mongodb->getCollection('employee_schedule');
        $collection->remove([
            'employee_id' => new ObjectId($schedule->getId()->getValue()),
            'start_datetime' => new UTCDateTime($schedule->getStartDateTime()->format('Uv'))
        ]);
    }

    public function removeByEmployeeId(EmployeeSchedules $schedule): void
    {
        $collection = \Yii::$app->mongodb->getCollection('employee_schedule');
        $collection->remove([
            'employee_id' => new ObjectId($schedule->getId()->getValue())
        ]);
    }
}

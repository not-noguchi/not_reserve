<?php

namespace Tests\Unit\Services\Admin;

use App\Dao\ReserveDao;
use App\Dao\ScheduleDao;
use App\Dao\UserDao;
use App\Services\Admin\ScheduleService;
use Illuminate\Support\Collection;
use Mockery;
use PHPUnit\Framework\TestCase;

class ScheduleServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_it_marks_unscheduled_days_after_the_last_schedule_as_closed(): void
    {
        $scheduleInfo = collect([
            $this->schedule(1, '2026-12-27'),
            $this->schedule(2, '2026-12-28'),
            $this->schedule(3, '2026-12-29'),
        ]);

        $service = $this->serviceReturning($scheduleInfo, '2026-12-27', '2027-01-03');
        $events = $service->getBusinessSchedule('2026-12-27', '2027-01-03');

        $this->assertSame([
            '2026-12-30',
            '2026-12-31',
            '2027-01-01',
            '2027-01-02',
        ], $this->closedDates($events));
    }

    public function test_it_marks_the_entire_period_as_closed_when_no_schedule_exists(): void
    {
        $service = $this->serviceReturning(collect(), '2030-02-03', '2030-02-10');
        $events = $service->getBusinessSchedule('2030-02-03', '2030-02-10');

        $this->assertSame([
            '2030-02-03',
            '2030-02-04',
            '2030-02-05',
            '2030-02-06',
            '2030-02-07',
            '2030-02-08',
            '2030-02-09',
        ], $this->closedDates($events));
    }

    private function serviceReturning(Collection $scheduleInfo, string $startDate, string $endDate): ScheduleService
    {
        $scheduleDao = Mockery::mock(ScheduleDao::class);
        $scheduleDao
            ->shouldReceive('fetchSchedule')
            ->once()
            ->with($startDate, $endDate)
            ->andReturn($scheduleInfo);

        return new ScheduleService(
            Mockery::mock(ReserveDao::class),
            $scheduleDao,
            Mockery::mock(UserDao::class),
        );
    }

    private function schedule(int $id, string $useDate): object
    {
        return (object) [
            'id' => $id,
            'use_date' => $useDate,
            'start_time' => '08:00:00',
            'end_time' => '08:50:00',
            'is_weekdays' => 0,
        ];
    }

    private function closedDates(array $events): array
    {
        return array_values(array_map(
            fn (array $event): string => substr($event['start'], 0, 10),
            array_filter($events, fn (array $event): bool => ($event['display'] ?? null) === 'background'),
        ));
    }
}

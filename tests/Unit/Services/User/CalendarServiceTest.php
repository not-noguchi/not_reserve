<?php

namespace Tests\Unit\Services\User;

use App\Dao\ReserveDao;
use App\Dao\ScheduleDao;
use App\Dao\UserDao;
use App\Services\User\CalendarService;
use Illuminate\Support\Collection;
use Mockery;
use PHPUnit\Framework\TestCase;

class CalendarServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_it_marks_unscheduled_days_after_the_last_schedule_as_closed(): void
    {
        $service = $this->serviceReturning(collect([
            $this->schedule('2030-02-03'),
            $this->schedule('2030-02-04'),
        ]), '2030-02-03', '2030-02-10');

        $events = $service->getBusinessSchedule('2030-02-03', '2030-02-10', '001');

        $this->assertSame([
            '2030-02-05',
            '2030-02-06',
            '2030-02-07',
            '2030-02-08',
            '2030-02-09',
        ], array_column($events['closed'], 'date'));
    }

    public function test_it_marks_the_entire_period_as_closed_when_no_schedule_exists(): void
    {
        $service = $this->serviceReturning(collect(), '2030-02-03', '2030-02-10');

        $events = $service->getBusinessSchedule('2030-02-03', '2030-02-10', '001');

        $this->assertSame([
            '2030-02-03',
            '2030-02-04',
            '2030-02-05',
            '2030-02-06',
            '2030-02-07',
            '2030-02-08',
            '2030-02-09',
        ], array_column($events['closed'], 'date'));
    }

    private function serviceReturning(Collection $scheduleInfo, string $startDate, string $endDate): CalendarService
    {
        $scheduleDao = Mockery::mock(ScheduleDao::class);
        $scheduleDao
            ->shouldReceive('fetchSchedule')
            ->once()
            ->with($startDate, $endDate, 1)
            ->andReturn($scheduleInfo);

        $userDao = Mockery::mock(UserDao::class);
        $userDao
            ->shouldReceive('fetchUser')
            ->once()
            ->with('001', Mockery::type('string'))
            ->andReturn((object) ['plan_id' => 1]);

        return new CalendarService(
            Mockery::mock(ReserveDao::class),
            $scheduleDao,
            $userDao,
        );
    }

    private function schedule(string $useDate): object
    {
        return (object) [
            'use_date' => $useDate,
            'start_time' => '08:00:00',
            'end_time' => '08:50:00',
        ];
    }
}

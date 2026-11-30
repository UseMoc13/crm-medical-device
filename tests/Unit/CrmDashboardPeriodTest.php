<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\CrmDashboardPeriod;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

final class CrmDashboardPeriodTest extends TestCase
{
    public function test_default_year_to_date_is_stable(): void
    {
        $resolved = CrmDashboardPeriod::resolve(null, CarbonImmutable::parse('2026-11-30'));
        self::assertSame('year_to_date', $resolved['key']);
        self::assertSame('Year to date', $resolved['label']);
        self::assertSame('2026-01-01', $resolved['from']);
        self::assertSame('2026-11-30', $resolved['to']);
    }

    public function test_month_to_date_follows_calendar_month(): void
    {
        $resolved = CrmDashboardPeriod::resolve('month_to_date', CarbonImmutable::parse('2026-11-30'));
        self::assertSame('2026-11-01', $resolved['from']);
        self::assertSame('2026-11-30', $resolved['to']);
    }

    public function test_last_thirty_days_is_inclusive(): void
    {
        $resolved = CrmDashboardPeriod::resolve('last_30_days', CarbonImmutable::parse('2026-11-30'));
        self::assertSame('2026-11-01', $resolved['from']);
        self::assertSame('2026-11-30', $resolved['to']);
    }

    public function test_last_twelve_months_are_rolling(): void
    {
        $resolved = CrmDashboardPeriod::resolve('last_12_months', CarbonImmutable::parse('2026-11-30'));
        self::assertSame('2025-12-01', $resolved['from']);
        self::assertSame('2026-11-30', $resolved['to']);
    }

    public function test_invalid_or_array_input_falls_back_to_safe_default(): void
    {
        foreach (['all_time', '2020-01-01', '', ['year_to_date'], 8] as $invalid) {
            self::assertSame(
                'year_to_date',
                CrmDashboardPeriod::resolve($invalid, CarbonImmutable::parse('2026-11-30'))['key']
            );
        }
    }
}

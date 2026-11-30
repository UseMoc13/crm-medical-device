<?php

declare(strict_types=1);

namespace App\Services;

use Carbon\CarbonImmutable;

/**
 * Read-only period selector for invoice-date metrics. Snapshot KPIs (stocks,
 * active leads, open tickets, etc.) always refer to the current snapshot.
 */
final class CrmDashboardPeriod
{
    public const LABELS = [
        'year_to_date' => 'Year to date',
        'month_to_date' => 'Month to date',
        'last_30_days' => 'Last 30 days',
        'last_12_months' => 'Last 12 months',
    ];

    /** @return array{key:string,label:string,from:string,to:string} */
    public static function resolve(mixed $requested, ?CarbonImmutable $today = null): array
    {
        $key = is_string($requested) && isset(self::LABELS[$requested])
            ? $requested : 'year_to_date';

        $today ??= CarbonImmutable::today();
        $start = match ($key) {
            'month_to_date' => $today->startOfMonth(),
            'last_30_days' => $today->subDays(29),
            'last_12_months' => $today->subMonthsNoOverflow(12)->addDay(),
            default => $today->startOfYear(),
        };

        return [
            'key' => $key,
            'label' => self::LABELS[$key],
            'from' => $start->toDateString(),
            'to' => $today->toDateString(),
        ];
    }
}

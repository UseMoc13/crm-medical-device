<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\CrmDashboardCountCharts;
use PHPUnit\Framework\TestCase;

final class CrmDashboardCountChartsTest extends TestCase
{
    public function test_only_visible_count_metrics_generate_sales_chart(): void
    {
        $charts = CrmDashboardCountCharts::fromMetrics([
            'customers.total' => ['status' => 'visible', 'unit' => 'count', 'value' => 10],
            'leads.active' => ['status' => 'visible', 'unit' => 'count', 'value' => 4],
            'opportunities.total' => ['status' => 'restricted', 'unit' => 'count', 'value' => 1000],
            'invoices.invoiced' => ['status' => 'visible', 'unit' => 'IDR', 'value' => '50000'],
        ]);

        self::assertSame(['sales'], array_keys($charts));
        self::assertSame(['Customers', 'Active Leads'], array_column($charts['sales']['items'], 'label'));
        self::assertSame([10, 4], array_column($charts['sales']['items'], 'value'));
        self::assertSame([100.0, 40.0], array_column($charts['sales']['items'], 'width'));
    }

    public function test_separate_count_groups_can_be_selected_without_new_queries(): void
    {
        $charts = CrmDashboardCountCharts::fromMetrics([
            'service_tickets.total' => ['status' => 'visible', 'unit' => 'count', 'value' => 14],
            'installations.in_progress' => ['status' => 'visible', 'unit' => 'count', 'value' => 2],
            'warranties.expiring_30_days' => ['status' => 'visible', 'unit' => 'count', 'value' => 1],
            'deliveries.in_transit' => ['status' => 'visible', 'unit' => 'count', 'value' => 3],
            'inventory.below_minimum' => ['status' => 'visible', 'unit' => 'count', 'value' => 4],
        ]);

        self::assertSame(['service', 'operations'], array_keys($charts));
        self::assertEqualsWithDelta(14.3, $charts['service']['items'][1]['width'], 0.01);
        self::assertEqualsWithDelta(75.0, $charts['operations']['items'][0]['width'], 0.01);
    }

    public function test_zero_is_visible_but_never_fabricates_positive_bars(): void
    {
        $charts = CrmDashboardCountCharts::fromMetrics([
            'leads.active' => ['status' => 'visible', 'unit' => 'count', 'value' => 0],
        ]);

        self::assertSame(0, $charts['sales']['items'][0]['value']);
        self::assertSame(0.0, $charts['sales']['items'][0]['width']);
    }

    public function test_personal_workload_can_be_rendered_without_global_scope(): void
    {
        $charts = CrmDashboardCountCharts::fromMetrics(
            ['leads.active' => ['status' => 'restricted']],
            [
                ['key' => 'personal.leads', 'count' => 3, 'value' => '3'],
                ['key' => 'personal.activities', 'count' => 0, 'value' => '0'],
            ]
        );

        self::assertSame(['personal'], array_keys($charts));
        self::assertSame(['My Active Leads', 'My Upcoming Activities'], array_column($charts['personal']['items'], 'label'));
        self::assertSame([3, 0], array_column($charts['personal']['items'], 'value'));
        self::assertSame([100.0, 0.0], array_column($charts['personal']['items'], 'width'));
    }

    public function test_personal_metrics_without_raw_authorized_counts_are_ignored(): void
    {
        $charts = CrmDashboardCountCharts::fromMetrics([], [
            ['key' => 'personal.leads', 'value' => '999'],
            ['key' => 'personal.service_tickets', 'count' => -10],
            ['key' => 'personal.not_registered', 'count' => 1000],
        ]);
        self::assertSame([], $charts);
    }

    public function test_restricted_missing_and_malformed_counts_are_not_rendered(): void
    {
        $charts = CrmDashboardCountCharts::fromMetrics([
            'customers.total' => ['status' => 'restricted', 'unit' => 'count', 'value' => 1000],
            'leads.active' => ['status' => 'visible', 'unit' => 'count', 'value' => '999'],
            'opportunities.total' => ['status' => 'visible', 'unit' => 'count', 'value' => -5],
            'service_tickets.total' => ['status' => 'unavailable_schema'],
            'deliveries.in_transit' => ['status' => 'visible', 'unit' => 'IDR', 'value' => 10],
        ]);
        self::assertSame([], $charts);
    }
}

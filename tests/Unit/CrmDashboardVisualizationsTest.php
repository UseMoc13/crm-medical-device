<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\CrmDashboardVisualizations;
use PHPUnit\Framework\TestCase;

final class CrmDashboardVisualizationsTest extends TestCase
{
    public function test_sales_columns_include_only_valid_scoped_counts(): void
    {
        $visuals = CrmDashboardVisualizations::build([
            'customers.total' => ['status' => 'visible', 'unit' => 'count', 'value' => 90],
            'leads.active' => ['status' => 'visible', 'unit' => 'count', 'value' => 75],
            'opportunities.total' => ['status' => 'visible', 'unit' => 'count', 'value' => 650],
        ], [], null);

        self::assertSame(['sales_comparison'], array_keys($visuals));
        self::assertSame(
            ['Customers', 'Active Leads', 'Opportunities'],
            array_column($visuals['sales_comparison']['items'], 'label')
        );
        self::assertSame([90, 75, 650], array_column($visuals['sales_comparison']['items'], 'value'));
        self::assertSame(100.0, $visuals['sales_comparison']['items'][2]['height']);
        self::assertEqualsWithDelta(13.8, $visuals['sales_comparison']['items'][0]['height'], 0.01);
    }

    public function test_comparison_requires_two_independently_authorized_metrics(): void
    {
        $visuals = CrmDashboardVisualizations::build([
            'customers.total' => ['status' => 'visible', 'unit' => 'count', 'value' => 10],
            'leads.active' => ['status' => 'restricted', 'unit' => 'count', 'value' => 999],
            'opportunities.total' => ['status' => 'unavailable_schema', 'unit' => 'count', 'value' => 999],
            'service_tickets.total' => ['status' => 'visible', 'unit' => 'count', 'value' => '14'],
            'deliveries.in_transit' => ['status' => 'visible', 'unit' => 'count', 'value' => -2],
        ], [], null);

        self::assertSame([], $visuals);
    }

    public function test_operations_dot_plot_never_exposes_restricted_module_counts(): void
    {
        $visuals = CrmDashboardVisualizations::build([
            'service_tickets.total' => ['status' => 'visible', 'unit' => 'count', 'value' => 14],
            'installations.in_progress' => ['status' => 'restricted', 'unit' => 'count', 'value' => 200],
            'deliveries.in_transit' => ['status' => 'visible', 'unit' => 'count', 'value' => 1],
            'inventory.below_minimum' => ['status' => 'visible', 'unit' => 'count', 'value' => 4],
        ], [], null);

        self::assertSame(['operations_comparison'], array_keys($visuals));
        self::assertSame(
            ['Service Tickets', 'Deliveries In Transit', 'Low Stock Balances'],
            array_column($visuals['operations_comparison']['items'], 'label')
        );
        self::assertEqualsWithDelta(28.6, $visuals['operations_comparison']['items'][2]['height'], 0.01);
    }

    public function test_workload_donut_uses_only_valid_own_counts_and_exact_total(): void
    {
        $visuals = CrmDashboardVisualizations::build([], [
            ['key' => 'personal.leads', 'count' => 3],
            ['key' => 'personal.activities', 'count' => 1],
            ['key' => 'personal.service_tickets', 'count' => 0],
            ['key' => 'personal.leads', 'count' => 999], // duplicate key is ignored
            ['key' => 'personal.not_registered', 'count' => 800], // unknown key
            ['key' => 'personal.opportunities', 'count' => '900'], // malformed
        ], null);

        self::assertSame(['workload_donut'], array_keys($visuals));
        self::assertSame(4, $visuals['workload_donut']['total']);
        self::assertSame(['Active Leads', 'Upcoming Activities'], array_column($visuals['workload_donut']['items'], 'label'));
        self::assertSame([75.0, 25.0], array_column($visuals['workload_donut']['items'], 'percent'));
        self::assertStringContainsString('conic-gradient(', $visuals['workload_donut']['gradient']);
        self::assertStringContainsString('100.000%', $visuals['workload_donut']['gradient']);
        self::assertStringNotContainsString('999', $visuals['workload_donut']['gradient']);
    }

    public function test_zero_or_unavailable_personal_work_does_not_invent_donut_segments(): void
    {
        $visuals = CrmDashboardVisualizations::build([], [
            ['key' => 'personal.leads', 'count' => 0],
            ['key' => 'personal.activities', 'count' => 0],
            ['key' => 'personal.opportunities', 'count' => -10],
            ['key' => 'personal.service_tickets', 'value' => '5'],
        ], null);
        self::assertArrayNotHasKey('workload_donut', $visuals);
    }

    public function test_collection_gauge_only_uses_prevalidated_finance_data(): void
    {
        $finance = [
            'paid_percent' => 59.3,
            'display' => ['paid' => 'Rp 130.960.000', 'invoiced' => 'Rp 220.800.000'],
        ];
        $visuals = CrmDashboardVisualizations::build([], [], $finance);

        self::assertSame(['collection_gauge'], array_keys($visuals));
        self::assertSame(59.3, $visuals['collection_gauge']['percent']);
        self::assertSame('Rp 130.960.000', $visuals['collection_gauge']['paid']);

        self::assertArrayNotHasKey('collection_gauge', CrmDashboardVisualizations::build([], [], null));
        self::assertArrayNotHasKey('collection_gauge', CrmDashboardVisualizations::build([], [], [
            'paid_percent' => 140, 'display' => $finance['display'],
        ]));
        self::assertArrayNotHasKey('collection_gauge', CrmDashboardVisualizations::build([], [], [
            'paid_percent' => 50, 'display' => [],
        ]));
    }

    public function test_zero_sales_counts_are_displayable_when_both_are_visible(): void
    {
        $visuals = CrmDashboardVisualizations::build([
            'customers.total' => ['status' => 'visible', 'unit' => 'count', 'value' => 0],
            'leads.active' => ['status' => 'visible', 'unit' => 'count', 'value' => 0],
        ], [], null);

        self::assertSame([0.0, 0.0], array_column($visuals['sales_comparison']['items'], 'height'));
    }
}

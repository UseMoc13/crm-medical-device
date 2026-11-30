<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\CrmDashboardAlerts;
use PHPUnit\Framework\TestCase;

final class CrmDashboardAlertsTest extends TestCase
{
    private function permitted(array $routes = ['invoices.index', 'inventories.index', 'warranties.index']): callable
    {
        return static fn (string $route): bool => in_array($route, $routes, true);
    }

    public function test_positive_authorized_aggregates_generate_three_alerts_in_priority_order(): void
    {
        $metrics = [
            'invoices.overdue' => ['status' => 'visible', 'unit' => 'IDR', 'value' => '2000000.00'],
            'inventory.below_minimum' => ['status' => 'visible', 'unit' => 'count', 'value' => 4],
            'warranties.expiring_30_days' => ['status' => 'visible', 'unit' => 'count', 'value' => 2],
        ];

        $result = CrmDashboardAlerts::select($metrics, $this->permitted());

        self::assertSame(
            ['invoices.overdue', 'inventory.below_minimum', 'warranties.expiring_30_days'],
            array_column($result, 'key')
        );
        self::assertSame(['Rp 2.000.000', '4', '2'], array_column($result, 'value'));
        self::assertSame(['urgent', 'warning', 'warning'], array_column($result, 'severity'));
    }

    public function test_restricted_and_schema_unavailable_values_never_leak_into_alerts(): void
    {
        $metrics = [
            'invoices.overdue' => ['status' => 'restricted', 'unit' => 'IDR', 'value' => '500000000'],
            'inventory.below_minimum' => ['status' => 'unavailable_schema', 'unit' => 'count', 'value' => 100],
            'warranties.expiring_30_days' => ['status' => 'restricted'],
        ];
        self::assertSame([], CrmDashboardAlerts::select($metrics, $this->permitted()));
    }

    public function test_route_denial_still_hides_visible_aggregate(): void
    {
        $metrics = [
            'invoices.overdue' => ['status' => 'visible', 'unit' => 'IDR', 'value' => '2000000'],
            'inventory.below_minimum' => ['status' => 'visible', 'unit' => 'count', 'value' => 4],
        ];

        $result = CrmDashboardAlerts::select($metrics, $this->permitted(['inventories.index']));
        self::assertSame(['inventory.below_minimum'], array_column($result, 'key'));
    }

    public function test_zeros_are_not_reported_as_attention_items(): void
    {
        $metrics = [
            'invoices.overdue' => ['status' => 'visible', 'unit' => 'IDR', 'value' => '000.0000'],
            'inventory.below_minimum' => ['status' => 'visible', 'unit' => 'count', 'value' => 0],
            'warranties.expiring_30_days' => ['status' => 'visible', 'unit' => 'count', 'value' => 0],
        ];

        self::assertSame([], CrmDashboardAlerts::select($metrics, $this->permitted()));
    }

    public function test_malformed_negative_wrong_unit_and_non_integer_counts_are_ignored(): void
    {
        foreach (['-50.00', '1e6', 'NaN', '', '+120'] as $bad) {
            self::assertSame(
                [],
                CrmDashboardAlerts::select([
                    'invoices.overdue' => ['status' => 'visible', 'unit' => 'IDR', 'value' => $bad],
                ], $this->permitted())
            );
        }
        self::assertSame([], CrmDashboardAlerts::select([
            'inventory.below_minimum' => ['status' => 'visible', 'unit' => 'count', 'value' => '4'],
            'warranties.expiring_30_days' => ['status' => 'visible', 'unit' => 'IDR', 'value' => 6],
        ], $this->permitted()));
    }

    public function test_other_metrics_are_not_mischaracterized_as_alerts(): void
    {
        $metrics = [
            'service_tickets.total' => ['status' => 'visible', 'unit' => 'count', 'value' => 14],
            'deliveries.in_transit' => ['status' => 'visible', 'unit' => 'count', 'value' => 1],
            'opportunities.total' => ['status' => 'visible', 'unit' => 'count', 'value' => 650],
        ];

        self::assertSame([], CrmDashboardAlerts::select($metrics, $this->permitted()));
    }
}

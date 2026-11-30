<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\CrmDashboardCardSelector;
use PHPUnit\Framework\TestCase;

final class CrmDashboardCardSelectorTest extends TestCase
{
    /** @return array<string,mixed> */
    private function card(string $key, string $route, bool $active, string $value): array
    {
        return [
            'key' => $key,
            'route' => $route,
            'active' => $active,
            'value' => $value,
            'label' => $key,
            'hint' => 'Test fixture only',
            'family' => $route,
        ];
    }

    public function test_super_admin_zero_personal_assignments_do_not_hide_nonzero_operations(): void
    {
        $personal = [
            $this->card('personal.service_tickets', 'service-tickets.index', false, '0'),
            $this->card('personal.installations', 'installations.index', false, '0'),
            $this->card('personal.maintenance_schedules', 'maintenance.index', false, '0'),
            $this->card('personal.leads', 'leads.index', false, '0'),
        ];
        $aggregate = [
            $this->card('opportunities.total', 'opportunities.index', true, '650'),
            $this->card('deliveries.in_transit', 'deliveries.index', true, '1'),
            $this->card('invoices.outstanding', 'invoices.index', true, 'Rp 89.840.000'),
            $this->card('invoices.overdue', 'invoices.index', true, 'Rp 2.000.000'),
        ];

        $selected = CrmDashboardCardSelector::select($personal, $aggregate);
        self::assertCount(4, $selected);
        self::assertEqualsCanonicalizing([
            'invoices.overdue', 'opportunities.total',
            'deliveries.in_transit', 'personal.service_tickets',
        ], array_column($selected, 'key'));
        self::assertSame('invoices.overdue', $selected[0]['key']);
    }

    public function test_nonzero_personal_assignments_win_over_same_module_global_metric(): void
    {
        $selected = CrmDashboardCardSelector::select([
            $this->card('personal.service_tickets', 'service-tickets.index', true, '3'),
        ], [
            $this->card('service_tickets.total', 'service-tickets.index', true, '8'),
            $this->card('leads.active', 'leads.index', true, '9'),
        ], 2);

        self::assertSame(
            ['personal.service_tickets', 'leads.active'],
            array_column($selected, 'key')
        );
    }

    public function test_finance_only_role_can_fill_multiple_cards_from_its_only_module(): void
    {
        $selected = CrmDashboardCardSelector::select([], [
            $this->card('invoices.overdue', 'invoices.index', true, 'Rp 2.000.000'),
            $this->card('invoices.outstanding', 'invoices.index', true, 'Rp 5.000.000'),
            $this->card('invoices.paid', 'invoices.index', true, 'Rp 10.000.000'),
            $this->card('invoices.invoiced', 'invoices.index', true, 'Rp 15.000.000'),
        ]);

        self::assertCount(4, $selected);
        self::assertSame(4, count(array_unique(array_column($selected, 'key'))));
    }

    public function test_custom_and_multi_role_candidates_deduplicate_by_key_without_role_names(): void
    {
        $selected = CrmDashboardCardSelector::select([
            $this->card('personal.leads', 'leads.index', true, '2'),
            $this->card('personal.leads', 'leads.index', true, '2'),
            $this->card('personal.service_tickets', 'service-tickets.index', true, '3'),
        ], [
            $this->card('invoices.overdue', 'invoices.index', false, 'Rp 0'),
        ]);
        self::assertCount(3, $selected);
        self::assertSame(3, count(array_unique(array_column($selected, 'key'))));
    }

    public function test_zero_fallback_and_limit_zero_are_deterministic(): void
    {
        $personal = [
            $this->card('personal.leads', 'leads.index', false, '0'),
        ];
        $aggregate = [
            $this->card('leads.active', 'leads.index', false, '0'),
        ];
        self::assertSame('personal.leads', CrmDashboardCardSelector::select($personal, $aggregate, 1)[0]['key']);
        self::assertSame([], CrmDashboardCardSelector::select($personal, $aggregate, 0));
    }
}

<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\CrmDashboardWidgetCatalog;
use PHPUnit\Framework\TestCase;

final class CrmDashboardQuickLinkPriorityTest extends TestCase
{
    /** @return list<array{label:string,route:string}> */
    private function approved(): array
    {
        return [
            ['label' => 'New Lead', 'route' => 'leads.create'],
            ['label' => 'Customers', 'route' => 'customers.index'],
            ['label' => 'Service Tickets', 'route' => 'service-tickets.index'],
            ['label' => 'Inventory', 'route' => 'inventories.index'],
            ['label' => 'Invoices', 'route' => 'invoices.index'],
        ];
    }

    public function test_kpi_modules_are_prioritized_over_static_menu_order(): void
    {
        $links = CrmDashboardWidgetCatalog::prioritizeLinks(
            $this->approved(),
            ['invoices.index', 'inventories.index', 'service-tickets.index'],
            4
        );

        self::assertSame(
            ['invoices.index', 'inventories.index', 'service-tickets.index', 'leads.create'],
            array_column($links, 'route')
        );
    }

    public function test_priority_hints_never_add_unpermitted_routes(): void
    {
        $links = CrmDashboardWidgetCatalog::prioritizeLinks(
            [['label' => 'Customers', 'route' => 'customers.index']],
            ['users.index', 'invoices.index', 'customers.index'],
            6
        );

        self::assertSame(['customers.index'], array_column($links, 'route'));
    }

    public function test_duplicate_hints_and_permitted_links_do_not_duplicate_shortcuts(): void
    {
        $permitted = $this->approved();
        $permitted[] = ['label' => 'Duplicate Inventory', 'route' => 'inventories.index'];

        $links = CrmDashboardWidgetCatalog::prioritizeLinks(
            $permitted,
            ['inventories.index', 'inventories.index', 'customers.index'],
            6
        );

        self::assertSame('inventories.index', $links[0]['route']);
        self::assertSame('Inventory', $links[0]['label']);
        self::assertSame(
            count($links),
            count(array_unique(array_column($links, 'route')))
        );
    }

    public function test_limits_are_respected_and_zero_is_empty(): void
    {
        self::assertCount(
            2,
            CrmDashboardWidgetCatalog::prioritizeLinks($this->approved(), [], 2)
        );
        self::assertSame(
            [],
            CrmDashboardWidgetCatalog::prioritizeLinks($this->approved(), [], 0)
        );
    }
}

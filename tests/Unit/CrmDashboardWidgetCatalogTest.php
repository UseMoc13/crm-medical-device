<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\User;
use App\Services\CrmDashboardWidgetCatalog;
use App\Services\CrmPermissionResolver;
use PHPUnit\Framework\TestCase;

final class CrmDashboardWidgetCatalogTest extends TestCase
{
    private function catalog(array $grants, bool $superAdmin = false): CrmDashboardWidgetCatalog
    {
        $permissions = new class($grants, $superAdmin) extends CrmPermissionResolver {
            public function __construct(private array $grants, private bool $admin) {}
            public function allows(User $user, string $permissionName): bool
            {
                return $this->admin || in_array($permissionName, $this->grants, true);
            }
            public function isSuperAdmin(User $user): bool
            {
                return $this->admin;
            }
        };
        return new CrmDashboardWidgetCatalog($permissions);
    }

    public function test_custom_role_can_see_its_granted_route_without_a_known_role_name(): void
    {
        $catalog = $this->catalog(['sales_crm.access', 'crm_page.opportunities.view']);
        $actor = new User();

        self::assertTrue($catalog->routeAllowed($actor, 'opportunities.index'));
        self::assertFalse($catalog->routeAllowed($actor, 'opportunities.create'));
        self::assertFalse($catalog->routeAllowed($actor, 'service-tickets.index'));
    }

    public function test_multi_role_permissions_form_an_effective_union(): void
    {
        $catalog = $this->catalog([
            'sales_crm.access', 'crm_page.opportunities.view',
            'service.access', 'crm_page.service_tickets.view',
        ]);
        $actor = new User();

        self::assertTrue($catalog->routeAllowed($actor, 'opportunities.index'));
        self::assertTrue($catalog->routeAllowed($actor, 'service-tickets.index'));
        self::assertFalse($catalog->routeAllowed($actor, 'invoices.index'));
    }

    public function test_protected_pages_are_super_admin_only_even_with_unrelated_grants(): void
    {
        $actor = new User();
        $ordinary = $this->catalog(['crm_page.users.view', 'customer_lead.access']);
        self::assertFalse($ordinary->routeAllowed($actor, 'users.index'));
        self::assertTrue($this->catalog([], true)->routeAllowed($actor, 'users.index'));
    }

    public function test_metric_cards_never_render_restricted_or_malformed_values(): void
    {
        $catalog = $this->catalog([]);
        $cards = $catalog->metricCards([
            'leads.active' => ['status' => 'visible', 'unit' => 'count', 'value' => 7],
            'opportunities.total' => ['status' => 'restricted', 'unit' => 'count', 'value' => 99],
            'service_tickets.total' => ['status' => 'visible', 'unit' => 'count', 'value' => -3],
            'invoices.outstanding' => ['status' => 'visible', 'unit' => 'IDR', 'value' => '1500000.00'],
            'invoices.overdue' => ['status' => 'visible', 'unit' => 'IDR', 'value' => 'not a number'],
        ]);

        self::assertCount(2, $cards);
        self::assertSame('leads.active', $cards[0]['key']);
        self::assertSame('7', $cards[0]['value']);
        self::assertSame('invoices.outstanding', $cards[1]['key']);
        self::assertSame('Rp 1.500.000', $cards[1]['value']);
        self::assertTrue($cards[0]['active']);
        self::assertTrue($cards[1]['active']);


    public function test_zero_values_are_not_eligible_as_active_cards(): void
    {
        $cards = $this->catalog([])->metricCards([
            'service_tickets.total' => ['status' => 'visible', 'unit' => 'count', 'value' => 0],
            'invoices.outstanding' => ['status' => 'visible', 'unit' => 'IDR', 'value' => '0.00'],
            'invoices.overdue' => ['status' => 'visible', 'unit' => 'IDR', 'value' => '0.01'],
        ]);

        self::assertCount(3, $cards);
        self::assertFalse($cards[0]['active']);
        self::assertFalse($cards[1]['active']);
        self::assertTrue($cards[2]['active']);
    }
    }
}

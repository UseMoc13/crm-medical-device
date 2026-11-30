<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Route;

/**
 * D1: Widget eligibility is derived from effective permissions, NEVER role names.
 * A custom role and any combination of roles use the same route authorization
 * policy as the actual CRM endpoints. A metric's own scope decision must also
 * be "visible" before its value is considered for the dashboard.
 */
final class CrmDashboardWidgetCatalog
{
    private const METRICS = [
        'service_tickets.total' => ['Service Tickets', 'Current permitted tickets', 'service-tickets.index', 'service_tickets'],
        'leads.active' => ['Active Leads', 'Open leads in your scope', 'leads.index', 'leads'],
        'opportunities.total' => ['Opportunities', 'Opportunities in your scope', 'opportunities.index', 'opportunities'],
        'installations.in_progress' => ['Installations in Progress', 'Active installations', 'installations.index', 'installations'],
        'deliveries.in_transit' => ['Deliveries in Transit', 'Shipments currently in transit', 'deliveries.index', 'deliveries'],
        'inventory.below_minimum' => ['Low Stock', 'Warehouse balances below minimum', 'inventories.index', 'inventories'],
        'invoices.outstanding' => ['Outstanding', 'Sent invoice value this year', 'invoices.index', 'invoices'],
        'invoices.overdue' => ['Overdue', 'Overdue sent invoices this year', 'invoices.index', 'invoices_overdue'],
        'customers.total' => ['Customers', 'Customers in your scope', 'customers.index', 'customers'],
        'warranties.expiring_30_days' => ['Expiring Warranties', 'Active warranties expiring in 30 days', 'warranties.index', 'warranties'],
        'invoices.paid' => ['Paid', 'Paid invoices by invoice date', 'invoices.index', 'invoices_paid'],
        'invoices.invoiced' => ['Invoiced', 'Sent and paid invoice value', 'invoices.index', 'invoices_total'],
    ];

    private const QUICK_LINKS = [
        ['New Activity', 'activities.create'],
        ['New Lead', 'leads.create'],
        ['New Opportunity', 'opportunities.create'],
        ['New Quotation', 'quotations.create'],
        ['Customers', 'customers.index'],
        ['Sales Orders', 'sales-orders.index'],
        ['Products', 'products.index'],
        ['Inventory', 'inventories.index'],
        ['Stock Movement', 'stock-movements.create'],
        ['Deliveries', 'deliveries.index'],
        ['Installations', 'installations.index'],
        ['Service Tickets', 'service-tickets.index'],
        ['Maintenance', 'maintenance.index'],
        ['Invoices', 'invoices.index'],
        ['Reports', 'reports.index'],
        ['Manage Announcements', 'announcement-management.index'],
        ['Manage Users', 'users.index'],
    ];

    public function __construct(private readonly CrmPermissionResolver $permissions) {}

    /**
     * Even a Super Admin uses the existing managed-route policy. Unmanaged
     * routes are not promoted to a dashboard shortcut by default.
     */
    public function routeAllowed(User $actor, string $routeName): bool
    {
        $policy = CrmRouteAuthorizationPolicy::forRoute($routeName);
        if (!($policy['managed'] ?? false)) {
            return false;
        }
        if ($policy['super_admin']) {
            return $this->permissions->isSuperAdmin($actor);
        }
        if ($policy['permissions'] === []) {
            return false;
        }
        foreach ($policy['permissions'] as $permission) {
            if (!$this->permissions->allows($actor, $permission)) {
                return false;
            }
        }
        return true;
    }

    /** @return list<array{label:string,route:string}> */
    public function quickLinks(User $actor, int $limit = 6): array
    {
        $links = [];
        foreach (self::QUICK_LINKS as [$label, $route]) {
            if (!Route::has($route) || !$this->routeAllowed($actor, $route)) {
                continue;
            }
            $links[] = ['label' => $label, 'route' => $route];
            if (count($links) >= max(0, $limit)) {
                break;
            }
        }
        return $links;
    }

    /**
     * @param array<string,array<string,mixed>> $metrics Output from CrmScopedKpiQuery.
     * @return list<array{key:string,label:string,value:string,hint:string,route:string,family:string}>
     */
    public function metricCards(array $metrics, int $limit = 12): array
    {
        $cards = [];
        foreach (self::METRICS as $id => [$label, $hint, $route, $family]) {
            $metric = $metrics[$id] ?? [];
            if (($metric['status'] ?? null) !== 'visible') {
                continue;
            }
            $value = null;
            $active = false;
            if (($metric['unit'] ?? null) === 'count'
                && is_int($metric['value'] ?? null) && $metric['value'] >= 0) {
                $value = number_format($metric['value'], 0, ',', '.');
                $active = $metric['value'] > 0;
            } elseif (($metric['unit'] ?? null) === 'IDR' && is_string($metric['value'] ?? null)) {
                $formatted = CrmDashboardViewData::formatDecimalIdr($metric['value']);
                if ($formatted !== null) {
                    $value = 'Rp ' . $formatted;
                    $active = preg_match('/^-?0+(?:\.0+)?$/D', $metric['value']) !== 1;
                }
            }
            if ($value === null) {
                continue;
            }
            $cards[] = compact('label', 'value', 'hint', 'route', 'family', 'active')
                + ['key' => $id];
            if (count($cards) >= max(0, $limit)) {
                break;
            }
        }
        return $cards;
    }
}

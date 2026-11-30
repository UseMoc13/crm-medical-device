<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\CrmDashboardAlerts;
use App\Services\CrmDashboardFinanceVisual;
use App\Services\CrmDashboardViewData;
use App\Services\CrmDashboardWidgetCatalog;
use App\Services\CrmDashboardWorkQuery;
use App\Services\CrmPermissionResolver;
use App\Services\CrmScopedKpiQuery;
use Carbon\CarbonImmutable;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

/**
 * D5: SQL-backed RBAC/dashboard regression using an isolated SQLite in-memory
 * schema; NEVER creates, migrates, or changes CRM's real PostgreSQL database.
 */
final class CrmDashboardRoleScopeIntegrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // A deliberate, fail-closed safety check: even when launched from a
        // Railway-connected terminal, this test may NEVER write to PostgreSQL.
        if (DB::connection()->getDriverName() !== 'sqlite'
            || DB::connection()->getDatabaseName() !== ':memory:') {
            throw new RuntimeException('D5 integration tests require SQLite :memory:. Refusing database writes.');
        }

        Schema::create('users', function (Blueprint $t) {
            $t->string('user_id')->primary();
            $t->string('name');
            $t->string('email');
            $t->string('password');
            $t->string('branch_id')->nullable();
        });
        Schema::create('roles', function (Blueprint $t) {
            $t->string('role_id')->primary();
            $t->string('role_name');
            $t->boolean('is_system')->default(false);
        });
        Schema::create('user_roles', function (Blueprint $t) {
            $t->string('user_id');
            $t->string('role_id');
            $t->boolean('is_primary')->default(false);
        });
        Schema::create('permissions', function (Blueprint $t) {
            $t->string('permission_id')->primary();
            $t->string('permission_name')->unique();
        });
        Schema::create('role_permissions', function (Blueprint $t) {
            $t->string('role_id');
            $t->string('permission_id');
            $t->string('data_scope')->nullable();
        });
        Schema::create('leads', function (Blueprint $t) {
            $t->string('lead_id')->primary();
            $t->string('user_id')->nullable();
            $t->string('company_name');
            $t->string('status');
            $t->timestamp('created_at')->nullable();
        });
        Schema::create('service_tickets', function (Blueprint $t) {
            $t->string('service_ticket_id')->primary();
            $t->string('user_id')->nullable();
            $t->string('title');
            $t->string('status');
            $t->string('priority')->nullable();
            $t->timestamp('opened_at')->nullable();
        });
        Schema::create('invoices', function (Blueprint $t) {
            $t->string('invoice_id')->primary();
            $t->date('invoice_date');
            $t->date('due_date');
            $t->string('status');
            $t->decimal('total_amount', 18, 2);
        });
        Schema::create('inventories', function (Blueprint $t) {
            $t->string('inventory_id')->primary();
            $t->integer('quantity');
            $t->integer('minimum_stock')->nullable();
        });
        Schema::create('deliveries', function (Blueprint $t) {
            $t->string('delivery_id')->primary();
            $t->string('status');
        });

        DB::table('users')->insert([
            ['user_id' => 'u1', 'name' => 'User One', 'email' => 'u1@example.test', 'password' => 'unused', 'branch_id' => 'b1'],
            ['user_id' => 'u2', 'name' => 'User Two', 'email' => 'u2@example.test', 'password' => 'unused', 'branch_id' => 'b1'],
            ['user_id' => 'u3', 'name' => 'User Three', 'email' => 'u3@example.test', 'password' => 'unused', 'branch_id' => 'b2'],
        ]);

        // No migrations, no remote connection, no default production seeders.
        config()->set('crm_data_scope.leads_enabled', false);
        config()->set('crm_data_scope.service_tickets_enabled', false);
    }

    private function role(string $id, string $name, bool $system = false): void
    {
        DB::table('roles')->insert([
            'role_id' => $id, 'role_name' => $name, 'is_system' => $system,
        ]);
    }

    private function assign(string $user, string $role): void
    {
        DB::table('user_roles')->insert(['user_id' => $user, 'role_id' => $role]);
    }

    private function grant(string $role, string $permission, ?string $scope = null): void
    {
        // Permission names are globally unique, while role grants vary by role.
        $id = DB::table('permissions')->where('permission_name', $permission)->value('permission_id');
        if ($id === null) {
            $id = 'p' . (DB::table('permissions')->count() + 1);
            DB::table('permissions')->insert(['permission_id' => $id, 'permission_name' => $permission]);
        }
        DB::table('role_permissions')->insert([
            'role_id' => $role, 'permission_id' => $id, 'data_scope' => $scope,
        ]);
    }

    private function actor(string $user = 'u1'): User
    {
        $actor = User::query()->findOrFail($user);
        Auth::guard('web')->setUser($actor);
        return $actor;
    }

    private function lead(string $id, ?string $user, string $status = 'New'): void
    {
        DB::table('leads')->insert([
            'lead_id' => $id, 'user_id' => $user, 'company_name' => 'Test ' . $id,
            'status' => $status, 'created_at' => '2026-11-30 10:00:00',
        ]);
    }

    private function ticket(string $id, ?string $user, string $status = 'open'): void
    {
        DB::table('service_tickets')->insert([
            'service_ticket_id' => $id, 'user_id' => $user, 'title' => 'Ticket ' . $id,
            'status' => $status, 'priority' => 'High', 'opened_at' => '2026-11-30 11:00:00',
        ]);
    }

    public function test_complete_dashboard_view_model_uses_sql_backed_custom_role_permissions(): void
    {
        $this->role('custom', 'Regional Sales Reviewer');
        $this->assign('u1', 'custom');
        $this->grant('custom', 'customer_lead.access');
        $this->grant('custom', 'crm_page.leads.view', 'own');
        $this->lead('l1', 'u1');
        $this->lead('l2', 'u2');
        $this->actor();

        // Exercise the same composed read model invoked by DashboardController.
        $view = app(CrmDashboardViewData::class)->forCurrentUser();

        self::assertSame('personal.leads', $view['dashboardKpis'][0]['key']);
        self::assertSame('1', $view['dashboardKpis'][0]['value']);
        self::assertSame(['l1'], array_column($view['dashboardWork'], 'record_id'));
        self::assertContains('leads.index', array_column($view['dashboardLinks'], 'route'));
        self::assertNotContains('leads.create', array_column($view['dashboardLinks'], 'route'));
        self::assertSame([], $view['dashboardAlerts']);
        self::assertNull($view['dashboardFinance']);
        self::assertTrue($view['recentActivities']->isEmpty());
        self::assertArrayHasKey('count_chart', $view['dashboardWidgetOptions']);
        self::assertArrayHasKey('personal', $view['dashboardCountCharts']);
        self::assertArrayHasKey('workload_donut', $view['dashboardVisualizations']);
        self::assertArrayHasKey('workload_donut', $view['dashboardWidgetOptions']);
        self::assertSame(1, $view['dashboardVisualizations']['workload_donut']['total']);
        // D9: Personal work is promoted while duplicate and empty panels
        // remain available in Customize, not enabled by default.
        self::assertTrue($view['dashboardWidgetOptions']['kpi_cards']['default']);
        self::assertTrue($view['dashboardWidgetOptions']['action_center']['default']);
        self::assertTrue($view['dashboardWidgetOptions']['quick_actions']['default']);
        self::assertTrue($view['dashboardWidgetOptions']['workload_donut']['default']);
        self::assertFalse($view['dashboardWidgetOptions']['count_chart']['default']);
        self::assertFalse($view['dashboardWidgetOptions']['all_kpis']['default']);
        self::assertFalse($view['dashboardWidgetOptions']['module_directory']['default']);
        self::assertFalse($view['dashboardWidgetOptions']['workload_overview']['default']);
        self::assertArrayNotHasKey('sales_comparison', $view['dashboardVisualizations']);
        self::assertArrayNotHasKey('operations_comparison', $view['dashboardVisualizations']);
        self::assertArrayNotHasKey('collection_gauge', $view['dashboardVisualizations']);
        self::assertArrayHasKey('sales', $view['dashboardCountCharts']);
        self::assertArrayNotHasKey('finance_chart', $view['dashboardWidgetOptions']);
        // D7 extra sections inherit the exact existing effective permissions.
        self::assertArrayHasKey('module_directory', $view['dashboardWidgetOptions']);
        self::assertArrayHasKey('all_kpis', $view['dashboardWidgetOptions']);
        self::assertArrayHasKey('workload_overview', $view['dashboardWidgetOptions']);
        self::assertContains('leads.index', array_column($view['dashboardModuleDirectory'], 'route'));
        self::assertNotContains('invoices.index', array_column($view['dashboardModuleDirectory'], 'route'));
        self::assertNotContains('users.index', array_column($view['dashboardModuleDirectory'], 'route'));
        self::assertContains('personal.leads', array_column($view['dashboardAllKpis'], 'key'));
        self::assertNotContains('invoices.invoiced', array_column($view['dashboardAllKpis'], 'key'));
        self::assertContains('personal.leads', array_column($view['dashboardPersonalBreakdown'], 'key'));
        self::assertArrayNotHasKey('recent_activities', $view['dashboardWidgetOptions']);
    }

    public function test_custom_role_own_leads_are_scoped_and_view_only_shortcut_works(): void
    {
        $this->role('custom', 'Sales & Service Coordinator');
        $this->assign('u1', 'custom');
        $this->grant('custom', 'customer_lead.access');
        $this->grant('custom', 'crm_page.leads.view', 'own');
        $this->lead('l1', 'u1');
        $this->lead('l2', 'u2');
        $this->lead('l3', 'u3');

        $user = $this->actor();
        $metrics = app(CrmScopedKpiQuery::class)->run()['metrics'];

        self::assertSame('visible', $metrics['leads.active']['status']);
        self::assertSame(1, $metrics['leads.active']['value']);
        self::assertSame('restricted', $metrics['invoices.overdue']['status']);

        $catalog = app(CrmDashboardWidgetCatalog::class);
        self::assertTrue($catalog->routeAllowed($user, 'leads.index'));
        self::assertFalse($catalog->routeAllowed($user, 'leads.create'));

        $links = $catalog->quickLinks($user, 6, ['leads.index', 'invoices.index']);
        self::assertContains('leads.index', array_column($links, 'route'));
        self::assertNotContains('leads.create', array_column($links, 'route'));
        self::assertNotContains('invoices.index', array_column($links, 'route'));

        $work = app(CrmDashboardWorkQuery::class)->forUser($user);
        self::assertSame(['l1'], array_column($work['items'], 'record_id'));
    }

    public function test_multi_role_union_shows_personal_leads_and_tickets_but_not_billing(): void
    {
        $this->role('sales', 'Sales');
        $this->role('service', 'Technician');
        $this->assign('u1', 'sales');
        $this->assign('u1', 'service');
        $this->grant('sales', 'customer_lead.access');
        $this->grant('sales', 'crm_page.leads.view', 'own');
        $this->grant('service', 'service.access');
        $this->grant('service', 'crm_page.service_tickets.view', 'assigned');
        $this->lead('l1', 'u1');
        $this->lead('l2', 'u2');
        $this->ticket('t1', 'u1');
        $this->ticket('t2', 'u2');

        $user = $this->actor();
        $permissions = app(CrmPermissionResolver::class);
        self::assertTrue($permissions->allows($user, 'crm_page.leads.view'));
        self::assertTrue($permissions->allows($user, 'crm_page.service_tickets.view'));
        self::assertFalse($permissions->allows($user, 'crm_page.invoices.view'));

        $metrics = app(CrmScopedKpiQuery::class)->run()['metrics'];
        self::assertSame(1, $metrics['leads.active']['value']);
        self::assertSame(1, $metrics['service_tickets.total']['value']);
        self::assertSame('restricted', $metrics['invoices.overdue']['status']);
        self::assertNull(CrmDashboardFinanceVisual::fromMetrics($metrics));
        self::assertSame([], app(CrmDashboardAlerts::class)->forUser($user, $metrics));

        $work = app(CrmDashboardWorkQuery::class)->forUser($user);
        self::assertEqualsCanonicalizing(['l1', 't1'], array_column($work['items'], 'record_id'));
    }

    public function test_missing_scope_never_expands_aggregate_and_enabled_pilot_hides_unscoped_work(): void
    {
        $this->role('custom', 'View Leads Only');
        $this->assign('u1', 'custom');
        $this->grant('custom', 'customer_lead.access');
        $this->grant('custom', 'crm_page.leads.view', null);
        $this->lead('l1', 'u1');
        $this->lead('l2', 'u2');

        $user = $this->actor();
        $metrics = app(CrmScopedKpiQuery::class)->run()['metrics'];

        self::assertSame('restricted', $metrics['leads.active']['status']);
        self::assertArrayNotHasKey('value', $metrics['leads.active']);
        // Pilot disabled: personal work still has explicit user_id match.
        self::assertSame(['l1'], array_column(app(CrmDashboardWorkQuery::class)->forUser($user)['items'], 'record_id'));

        // Pilot enabled: missing explicit scope becomes no matching rows.
        config()->set('crm_data_scope.leads_enabled', true);
        $work = app(CrmDashboardWorkQuery::class)->forUser($user);
        self::assertSame([], $work['items']);
        self::assertSame('0', $work['kpis'][0]['value']);
    }

    public function test_removing_permission_updates_shortcuts_metrics_and_work_immediately(): void
    {
        $this->role('custom', 'Restricted Custom Role');
        $this->assign('u1', 'custom');
        $this->grant('custom', 'customer_lead.access');
        $this->grant('custom', 'crm_page.leads.view', 'own');
        $this->lead('l1', 'u1');
        $user = $this->actor();

        self::assertTrue(app(CrmDashboardWidgetCatalog::class)->routeAllowed($user, 'leads.index'));
        self::assertSame(1, app(CrmScopedKpiQuery::class)->run()['metrics']['leads.active']['value']);
        self::assertCount(1, app(CrmDashboardWorkQuery::class)->forUser($user)['items']);

        $id = DB::table('permissions')->where('permission_name', 'crm_page.leads.view')->value('permission_id');
        DB::table('role_permissions')->where('role_id', 'custom')->where('permission_id', $id)->delete();

        self::assertFalse(app(CrmDashboardWidgetCatalog::class)->routeAllowed($user, 'leads.index'));
        $metric = app(CrmScopedKpiQuery::class)->run()['metrics']['leads.active'];
        self::assertSame('restricted', $metric['status']);
        self::assertArrayNotHasKey('value', $metric);
        self::assertSame([], app(CrmDashboardWorkQuery::class)->forUser($user)['items']);
    }

    public function test_branch_scope_counts_same_branch_but_not_different_branch_or_unassigned(): void
    {
        $this->role('custom', 'Regional Sales Coordinator');
        $this->assign('u1', 'custom');
        $this->grant('custom', 'customer_lead.access');
        $this->grant('custom', 'crm_page.leads.view', 'branch');
        $this->lead('l1', 'u1');
        $this->lead('l2', 'u2');
        $this->lead('l3', 'u3');
        $this->lead('l4', null);

        $user = $this->actor();
        $result = app(CrmScopedKpiQuery::class)->run()['metrics']['leads.active'];
        self::assertSame(2, $result['value']);

        // Personal work remains owned by this user, not a branch-wide inbox.
        self::assertSame(['l1'], array_column(app(CrmDashboardWorkQuery::class)->forUser($user)['items'], 'record_id'));
    }

    public function test_fake_super_admin_role_is_not_a_privileged_system_role(): void
    {
        $this->role('fake', 'Super Admin', false);
        $this->role('real', 'Super Admin', true);
        $this->assign('u1', 'fake');

        $user = $this->actor();
        $permissions = app(CrmPermissionResolver::class);
        self::assertFalse($permissions->isSuperAdmin($user));
        self::assertFalse(app(CrmDashboardWidgetCatalog::class)->routeAllowed($user, 'users.index'));

        $this->assign('u1', 'real');
        self::assertTrue($permissions->isSuperAdmin($user));
        self::assertTrue(app(CrmDashboardWidgetCatalog::class)->routeAllowed($user, 'users.index'));
    }

    public function test_warehouse_only_role_sees_low_stock_alert_but_not_finance(): void
    {
        $this->role('warehouse', 'Warehouse Operator');
        $this->assign('u1', 'warehouse');
        $this->grant('warehouse', 'inventory.access');
        $this->grant('warehouse', 'crm_page.inventories.view', 'all');
        DB::table('inventories')->insert([
            ['inventory_id' => 's1', 'quantity' => 3, 'minimum_stock' => 10],
            ['inventory_id' => 's2', 'quantity' => 11, 'minimum_stock' => 10],
            ['inventory_id' => 's3', 'quantity' => 0, 'minimum_stock' => null],
        ]);

        $user = $this->actor();
        $metrics = app(CrmScopedKpiQuery::class)->run()['metrics'];
        self::assertSame(1, $metrics['inventory.below_minimum']['value']);
        self::assertSame('restricted', $metrics['invoices.overdue']['status']);
        self::assertSame(
            ['inventory.below_minimum'],
            array_column(app(CrmDashboardAlerts::class)->forUser($user, $metrics), 'key')
        );
        $links = app(CrmDashboardWidgetCatalog::class)->quickLinks($user, 6, ['inventories.index']);
        self::assertContains('inventories.index', array_column($links, 'route'));
        self::assertNotContains('invoices.index', array_column($links, 'route'));
        self::assertNotContains('stock-movements.create', array_column($links, 'route'));
    }

    public function test_delivery_view_only_role_gets_shipment_kpi_without_other_modules(): void
    {
        $this->role('delivery', 'Delivery Review');
        $this->assign('u1', 'delivery');
        $this->grant('delivery', 'delivery.access');
        $this->grant('delivery', 'crm_page.deliveries.view', 'all');
        DB::table('deliveries')->insert([
            ['delivery_id' => 'd1', 'status' => 'in_transit'],
            ['delivery_id' => 'd2', 'status' => 'pending'],
            ['delivery_id' => 'd3', 'status' => 'delivered'],
        ]);

        $user = $this->actor();
        $metrics = app(CrmScopedKpiQuery::class)->run()['metrics'];
        self::assertSame(1, $metrics['deliveries.in_transit']['value']);
        self::assertSame('restricted', $metrics['inventory.below_minimum']['status']);
        self::assertSame('restricted', $metrics['invoices.overdue']['status']);
        self::assertTrue(app(CrmDashboardWidgetCatalog::class)->routeAllowed($user, 'deliveries.index'));
        self::assertFalse(app(CrmDashboardWidgetCatalog::class)->routeAllowed($user, 'users.index'));
    }

    public function test_announcement_only_custom_role_gets_no_business_metrics(): void
    {
        $this->role('notice', 'Internal Communications');
        $this->assign('u1', 'notice');
        $this->grant('notice', 'announcements.manage');
        $this->grant('notice', 'crm_page.announcement_management.view');

        $user = $this->actor();
        $data = app(CrmDashboardViewData::class)->forCurrentUser();
        self::assertSame([], $data['dashboardKpis']);
        self::assertSame([], $data['dashboardAlerts']);
        self::assertNull($data['dashboardFinance']);
        self::assertSame([], $data['dashboardWork']);
        self::assertContains(
            'announcement-management.index',
            array_column($data['dashboardLinks'], 'route')
        );
        self::assertSame([], $data['dashboardAllKpis']);
        self::assertSame([], $data['dashboardPersonalBreakdown']);
        self::assertSame([], $data['dashboardVisualizations']);
        self::assertTrue($data['dashboardWidgetOptions']['quick_actions']['default']);
        self::assertTrue($data['dashboardWidgetOptions']['announcements']['default']);
        self::assertArrayNotHasKey('kpi_cards', $data['dashboardWidgetOptions']);
        self::assertFalse($data['dashboardWidgetOptions']['module_directory']['default']);
        self::assertArrayNotHasKey('workload_donut', $data['dashboardWidgetOptions']);
        self::assertArrayNotHasKey('collection_gauge', $data['dashboardWidgetOptions']);
        self::assertNotContains('invoices.index', array_column($data['dashboardModuleDirectory'], 'route'));
        self::assertNotContains('users.index', array_column($data['dashboardLinks'], 'route'));
    }

    public function test_invoice_period_changes_only_authorized_financial_kpis(): void
    {
        CarbonImmutable::setTestNow('2026-11-30 11:00:00');
        try {
            $this->role('fin', 'Custom Billing Reviewer');
            $this->assign('u1', 'fin');
            $this->grant('fin', 'billing.access');
            $this->grant('fin', 'crm_page.invoices.view', 'all');
            DB::table('invoices')->insert([
                ['invoice_id' => 'nov', 'invoice_date' => '2026-11-20', 'due_date' => '2026-11-25', 'status' => 'Sent', 'total_amount' => 100000],
                ['invoice_id' => 'oct', 'invoice_date' => '2026-10-20', 'due_date' => '2026-11-10', 'status' => 'Paid', 'total_amount' => 200000],
            ]);
            $this->actor();

            request()->query->set('invoice_period', 'month_to_date');
            $month = app(CrmDashboardViewData::class)->forCurrentUser();
            self::assertSame('month_to_date', $month['dashboardPeriod']['key']);
            self::assertSame('Rp 100.000', $month['dashboardFinance']['display']['outstanding']);
            self::assertSame('Rp 0', $month['dashboardFinance']['display']['paid']);
            self::assertSame('Rp 100.000', $month['dashboardAlerts'][0]['value']);
            self::assertSame(0.0, $month['dashboardVisualizations']['collection_gauge']['percent']);

            request()->query->set('invoice_period', 'year_to_date');
            $year = app(CrmDashboardViewData::class)->forCurrentUser();
            self::assertSame('year_to_date', $year['dashboardPeriod']['key']);
            self::assertSame('Rp 200.000', $year['dashboardFinance']['display']['paid']);
            self::assertSame('Rp 100.000', $year['dashboardFinance']['display']['outstanding']);
            self::assertArrayHasKey('collection_gauge', $year['dashboardWidgetOptions']);
            self::assertTrue($year['dashboardWidgetOptions']['finance_chart']['default']);
            self::assertFalse($year['dashboardWidgetOptions']['collection_gauge']['default']);
            self::assertFalse($year['dashboardWidgetOptions']['operational_overview']['default']);
            self::assertEqualsWithDelta(66.7, $year['dashboardVisualizations']['collection_gauge']['percent'], 0.01);

            request()->query->set('invoice_period', ['invalid']);
            $invalid = app(CrmDashboardViewData::class)->forCurrentUser();
            self::assertSame('year_to_date', $invalid['dashboardPeriod']['key']);
        } finally {
            CarbonImmutable::setTestNow();
        }
    }

    public function test_finance_aggregate_and_alert_require_explicit_all_scope_and_page_grant(): void
    {
        $this->role('finance', 'Finance Review');
        $this->assign('u1', 'finance');
        $this->grant('finance', 'billing.access');
        $this->grant('finance', 'crm_page.invoices.view', null);
        $today = CarbonImmutable::parse('2026-11-30');
        DB::table('invoices')->insert([
            ['invoice_id' => 'i1', 'invoice_date' => '2026-11-20', 'due_date' => '2026-11-25', 'status' => 'Sent', 'total_amount' => 100000],
            ['invoice_id' => 'i2', 'invoice_date' => '2026-11-21', 'due_date' => '2026-12-05', 'status' => 'Paid', 'total_amount' => 200000],
        ]);
        $user = $this->actor();
        $kpi = app(CrmScopedKpiQuery::class);

        $restricted = $kpi->run($today->startOfYear(), $today, $today)['metrics'];
        self::assertSame('restricted', $restricted['invoices.overdue']['status']);
        self::assertNull(CrmDashboardFinanceVisual::fromMetrics($restricted));
        self::assertSame([], app(CrmDashboardAlerts::class)->forUser($user, $restricted));

        DB::table('role_permissions')
            ->where('role_id', 'finance')
            ->where('permission_id', DB::table('permissions')->where('permission_name', 'crm_page.invoices.view')->value('permission_id'))
            ->update(['data_scope' => 'all']);

        $visible = $kpi->run($today->startOfYear(), $today, $today)['metrics'];
        self::assertSame('visible', $visible['invoices.overdue']['status']);
        self::assertSame('100000', (string) $visible['invoices.overdue']['value']);
        self::assertNotNull(CrmDashboardFinanceVisual::fromMetrics($visible));
        $alerts = app(CrmDashboardAlerts::class)->forUser($user, $visible);
        self::assertSame(['invoices.overdue'], array_column($alerts, 'key'));
    }
}

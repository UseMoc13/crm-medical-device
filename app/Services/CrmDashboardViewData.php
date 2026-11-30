<?php

namespace App\Services;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Collection;

/**
 * A7.6.3: Dashboard read model. Never runs global KPI counts, never grants
 * a permission, and never exposes free-text activity outside an explicit viewer scope.
 * Announcement publication is deliberately NOT handled here.
 */
final class CrmDashboardViewData
{
    public function __construct(
        private readonly CrmScopedKpiQuery $kpis,
        private readonly CrmPermissionResolver $permissions,
        private readonly CrmDataScope $dataScope,
        private readonly CrmDashboardWidgetCatalog $widgets,
        private readonly CrmDashboardWorkQuery $work,
        private readonly CrmDashboardAlerts $alerts,
    ) {}

    public function forCurrentUser(): array
    {
        $actor = Auth::guard('web')->user();
        if (!$actor instanceof User) {
            throw new AuthenticationException('Sign in before opening the CRM dashboard.');
        }

        // The period selector changes invoice-date metrics only. Snapshot
        // counts are still computed as of today in CrmScopedKpiQuery.
        $period = CrmDashboardPeriod::resolve(request()->query('invoice_period'));
        $metrics = $this->kpis->run(
            CarbonImmutable::parse($period['from']),
            CarbonImmutable::parse($period['to'])
        )['metrics'];
        $cards = self::present($metrics); // Preserve the pre-D1 presentation contract.
        $work = $this->work->forUser($actor);

        // D2: Active personal work is preferred, but zero assignments must
        // never hide useful operational metrics (e.g. for Super Admin).
        // Restriction and row-scope decisions remain with CrmScopedKpiQuery.
        $dashboardKpis = CrmDashboardCardSelector::select(
            $work['kpis'],
            $this->widgets->metricCards($metrics),
            4
        );

        // D4 alerts use the same scoped metric result. Each destination
        // independently passes the managed-route permission policy.
        $alerts = $this->alerts->forUser($actor, $metrics);
        $finance = CrmDashboardFinanceVisual::fromMetrics($metrics);
        $recentActivities = $this->recentActivities($actor);
        $charts = CrmDashboardCountCharts::fromMetrics($metrics, $work['kpis']);
        $visuals = CrmDashboardVisualizations::build($metrics, $work['kpis'], $finance);
        $hasPositiveCharts = false;
        foreach ($charts as $group) {
            foreach ($group['items'] as $item) {
                if ($item['value'] > 0) {
                    $hasPositiveCharts = true;
                    break 2;
                }
            }
        }
        // D7 reuses one authorized route discovery for both Quick Actions
        // and Module Directory, avoiding a second set of RBAC lookups.
        $moduleDirectory = $this->widgets->quickLinks($actor, 30);
        $links = CrmDashboardWidgetCatalog::prioritizeLinks(
            $moduleDirectory,
            array_merge(
                array_column($alerts, 'route'),
                array_map(
                    static fn (array $item): string => str_replace('.show', '.index', $item['route']),
                    $work['items']
                ),
                array_column($dashboardKpis, 'route')
            ),
            6
        );

        // All optional sections only use existing permission/scope decisions.
        // Browser-side widget positioning never grants page access.
        $allKpis = [];
        foreach (array_merge($work['kpis'], $this->widgets->metricCards($metrics, 30)) as $metric) {
            if (!isset($metric['key'], $metric['label'], $metric['value'], $metric['route'])) continue;
            $allKpis[$metric['key']] ??= $metric;
        }
        $allKpis = array_values($allKpis);
        $personalBreakdown = $work['kpis'];
        $positivePersonalWork = count(array_filter(
            $personalBreakdown,
            static fn (array $metric): bool => ($metric['active'] ?? false) === true
        )) > 0;

        // Available layout controls are computed on the server from the same
        // authorization decisions. Client preferences cannot add permissions.
        $widgetOptions = [];
        foreach ([
            'kpi_cards' => ['Key Indicators', 'Four prioritized KPIs', $dashboardKpis !== [], true],
            'action_center' => ['Action Center', 'Alerts and personal assignments', true,
                $alerts !== [] || $work['items'] !== []],
            'quick_actions' => ['Quick Actions', 'Permitted navigation shortcuts', $links !== [], true],
            'module_directory' => ['Module Directory', 'All permitted CRM navigation links', $moduleDirectory !== [], false],
            'all_kpis' => ['KPI Library', 'All your available KPI metrics', $allKpis !== [], false],
            'workload_overview' => ['Workload Overview', 'Your current assigned and owned counts', $personalBreakdown !== [], $positivePersonalWork],
            'count_chart' => ['Metrics Chart', 'Authorized counts and your personal workload', $charts !== [], $hasPositiveCharts],
            'sales_comparison' => ['Sales Comparison', 'Vertical comparison of accessible customer, lead and opportunity counts', isset($visuals['sales_comparison']), false],
            'operations_comparison' => ['Operational Snapshot', 'Visual comparison of accessible service, delivery and warehouse indicators', isset($visuals['operations_comparison']), false],
            'workload_donut' => ['Workload Composition', 'Proportions of your own assigned work types', isset($visuals['workload_donut']), true],
            'collection_gauge' => ['Invoice Collection Gauge', 'Percentage of invoiced value already paid', isset($visuals['collection_gauge']), false],
            'finance_chart' => ['Finance Chart', 'Paid versus outstanding invoices', $finance !== null, true],
            'operational_overview' => ['Operational Overview', 'Additional available KPI values', $cards['salesCards'] !== [], false],
            'announcements' => ['Latest Announcements', 'Published company announcements', true, true],
            'recent_activities' => ['Recent Activities', 'Activity entries in your permitted scope',
                $this->widgets->routeAllowed($actor, 'activities.index'), $recentActivities->isNotEmpty()],
        ] as $id => [$label, $description, $available, $default]) {
            if ($available) {
                $widgetOptions[$id] = compact('label', 'description', 'default');
            }
        }


        // D9: Compact defaults are chosen only from authorized, already
        // scoped sections. Nonzero signals prevent an empty work panel or
        // a chart containing only zero bars from dominating the home page.
        $activeCharts = [];
        if (isset($visuals['workload_donut'])) {
            $activeCharts[] = 'workload_donut';
        }
        if ($finance !== null) {
            $activeCharts[] = 'finance_chart';
        }
        foreach ([
            'sales_comparison' => 'sales_comparison',
            'operations_comparison' => 'operations_comparison',
        ] as $visualKey => $widgetKey) {
            foreach (($visuals[$visualKey]['items'] ?? []) as $item) {
                if (is_int($item['value'] ?? null) && $item['value'] > 0) {
                    $activeCharts[] = $widgetKey;
                    break;
                }
            }
        }
        if ($hasPositiveCharts) {
            $activeCharts[] = 'count_chart';
        }
        $widgetOptions = CrmDashboardLayoutAdvisor::recommend($widgetOptions, [
            'active_kpi' => count(array_filter(
                $dashboardKpis,
                static fn (array $card): bool => ($card['active'] ?? false) === true
            )) > 0,
            'needs_attention' => $alerts !== [],
            'has_assigned_work' => $work['items'] !== [],
            'has_recent_activities' => $recentActivities->isNotEmpty(),
            'active_charts' => $activeCharts,
        ]);

        return [
            'dashboardKpis' => $dashboardKpis,
            'dashboardLinks' => $links,
            'dashboardModuleDirectory' => $moduleDirectory,
            'dashboardAllKpis' => $allKpis,
            'dashboardPersonalBreakdown' => $personalBreakdown,
            'dashboardAlerts' => $alerts,
            'dashboardFinance' => $finance,
            'dashboardPeriod' => $period,
            'dashboardFinanceFilter' => ($metrics['invoices.invoiced']['status'] ?? '') === 'visible',
            'dashboardCountCharts' => $charts,
            'dashboardVisualizations' => $visuals,
            'dashboardWidgetOptions' => $widgetOptions,
            'dashboardWork' => $work['items'],
            'stats' => $cards['stats'],
            'statHints' => $cards['statHints'],
            'salesCards' => $cards['salesCards'],
            'recentActivities' => $recentActivities,
        ];
    }

    /** Pure presentation mapper: values are never read from restricted metrics. */
    public static function present(array $metrics): array
    {
        $map = [
            'customers' => ['customers.total', 'Customer database'],
            'leads' => ['leads.active', 'Current leads'],
            'opportunities' => ['opportunities.total', 'Current opportunities'],
            'service_tickets' => ['service_tickets.total', 'Current service tickets'],
        ];
        $stats = [];
        $hints = [];
        foreach ($map as $key => [$metricId, $label]) {
            $metric = $metrics[$metricId] ?? [];
            $visible = ($metric['status'] ?? null) === 'visible'
                && ($metric['unit'] ?? null) === 'count'
                && is_int($metric['value'] ?? null) && $metric['value'] >= 0;
            $stats[$key] = $visible ? number_format($metric['value'], 0, ',', '.') : '—';
            $hints[$key] = $visible ? $label : 'Not available for your access';
        }

        $definitions = [
            ['opportunities.total', 'Opportunities', 'Current visible opportunities'],
            ['deliveries.in_transit', 'Deliveries In Transit', 'Current in-transit deliveries'],
            ['invoices.invoiced', 'Total Invoiced', 'Sent + Paid · invoice-date period'],
            ['invoices.paid', 'Paid', 'Paid invoices · invoice-date period'],
            ['invoices.outstanding', 'Outstanding', 'Sent invoices · invoice-date period'],
            ['invoices.overdue', 'Overdue', 'Sent invoices past due date'],
        ];
        $sales = [];
        foreach ($definitions as [$metricId, $label, $hint]) {
            $metric = $metrics[$metricId] ?? [];
            if (($metric['status'] ?? null) !== 'visible') continue;
            $value = null;
            if (($metric['unit'] ?? null) === 'count' && is_int($metric['value'] ?? null) && $metric['value'] >= 0) {
                $value = number_format($metric['value'], 0, ',', '.');
            } elseif (($metric['unit'] ?? null) === 'IDR' && is_string($metric['value'] ?? null)) {
                $amount = self::formatDecimalIdr($metric['value']);
                if ($amount !== null) $value = 'Rp ' . $amount;
            }
            if ($value !== null) {
                $sales[] = ['label' => $label, 'value' => $value, 'hint' => $hint];
            }
        }

        return ['stats' => $stats, 'statHints' => $hints, 'salesCards' => $sales];
    }

    /** Format a decimal *string* without float conversion or currency rounding. */
    public static function formatDecimalIdr(string $decimal): ?string
    {
        if (!preg_match('/^-?\d+(?:\.\d+)?$/D', $decimal)) return null;
        $negative = str_starts_with($decimal, '-');
        $parts = explode('.', ltrim($decimal, '-'), 2);
        $whole = ltrim($parts[0], '0');
        $whole = $whole === '' ? '0' : $whole;
        $fraction = rtrim($parts[1] ?? '', '0');
        $formatted = preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $whole);
        return ($negative && ($whole !== '0' || $fraction !== '') ? '-' : '')
            . $formatted . ($fraction !== '' ? ',' . $fraction : '');
    }

    /**
     * No guest, no page permission or no audited owner column => no free text.
     * With explicit all scope, all rows may be listed. Otherwise owner, explicit
     * collaborator and optionally branch rows only; active opt-in scope narrows further.
     */
    private function recentActivities(User $actor): Collection
    {
        $page = CrmRoleAccessCatalog::PAGES['activities'];
        $viewPermission = CrmRoleAccessCatalog::key('activities', 'view');
        if (!$this->permissions->allows($actor, $page['base'])
            || !$this->permissions->allows($actor, $viewPermission)
            || !Schema::hasTable('activities')) {
            return collect();
        }
        foreach (['activity_id', 'user_id', 'subject', 'description', 'created_at'] as $column) {
            if (!Schema::hasColumn('activities', $column)) return collect();
        }

        $scope = $this->permissions->scopes($actor, $viewPermission);
        $viewer = (string) $actor->getKey();
        $query = DB::table('activities');
        if (!in_array('all', $scope, true)) {
            $collaboratorsAvailable = Schema::hasTable('workspace_collaboration_members')
                && Schema::hasColumn('workspace_collaboration_members', 'activity_id')
                && Schema::hasColumn('workspace_collaboration_members', 'user_id');
            $branchAllowed = in_array('branch', $scope, true)
                && $actor->branch_id !== null && Schema::hasTable('users')
                && Schema::hasColumn('users', 'branch_id');
            $query->where(function ($visible) use ($viewer, $collaboratorsAvailable, $branchAllowed, $actor) {
                $visible->where('activities.user_id', $viewer);
                if ($collaboratorsAvailable) {
                    $visible->orWhereExists(function ($members) use ($viewer) {
                        $members->selectRaw('1')->from('workspace_collaboration_members')
                            ->whereColumn('workspace_collaboration_members.activity_id', 'activities.activity_id')
                            ->where('workspace_collaboration_members.user_id', $viewer);
                    });
                }
                if ($branchAllowed) {
                    $visible->orWhereIn('activities.user_id', DB::table('users')
                        ->select('user_id')->where('branch_id', $actor->branch_id));
                }
            });
        }
        // Additional opt-in row scopes must narrow, never expand, this predicate.
        if ((bool) config('crm_data_scope.activities_enabled', false)) {
            $query = $this->dataScope->apply($query, $actor, 'activities', $scope);
        }
        return $query->select('activity_id', 'subject as title', 'description', 'created_at')
            ->orderByDesc('created_at')->limit(5)->get();
    }
}

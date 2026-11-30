<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

/**
 * D1: Personal work queues. Every row is bound to the authenticated user's
 * audited user_id owner/assignee field; no global ticket, customer, finance
 * or delivery free-text queries. Active row-scope pilots may narrow further.
 */
final class CrmDashboardWorkQuery
{
    private const SOURCES = [
        'service_tickets' => [
            'page' => 'service_tickets', 'route' => 'service-tickets.show',
            'id' => 'service_ticket_id', 'title' => 'title', 'date' => 'opened_at',
            'label' => 'Service Ticket', 'kpi' => 'Assigned Tickets', 'date_label' => 'Opened', 'priority_column' => 'priority',
            'statuses' => ['open', 'in_progress', 'on_hold'],
        ],
        'installations' => [
            'page' => 'installations', 'route' => 'installations.show',
            'id' => 'installation_id', 'title' => 'location', 'date' => 'created_at',
            'label' => 'Installation', 'kpi' => 'My Installations', 'date_label' => 'Created', 'due_column' => 'installation_date', 'due_label' => 'Planned',
            'statuses' => ['Scheduled', 'In Progress'],
        ],
        'maintenance_schedules' => [
            'page' => 'maintenance', 'route' => 'maintenance.show',
            'id' => 'maintenance_schedule_id', 'title' => 'maintenance_type', 'date' => 'scheduled_date',
            'label' => 'Maintenance', 'kpi' => 'My Maintenance', 'date_label' => 'Scheduled',
            'statuses' => ['Scheduled', 'In Progress'],
        ],
        'leads' => [
            'page' => 'leads', 'route' => 'leads.show',
            'id' => 'lead_id', 'title' => 'company_name', 'date' => 'created_at',
            'label' => 'Lead', 'kpi' => 'My Active Leads', 'date_label' => 'Added',
            'excluded' => ['closed', 'converted', 'lost'],
        ],
        'opportunities' => [
            'page' => 'opportunities', 'route' => 'opportunities.show',
            'id' => 'opportunity_id', 'title' => 'name', 'date' => 'created_at',
            'label' => 'Opportunity', 'kpi' => 'My Opportunities', 'date_label' => 'Created', 'due_column' => 'expected_close_date', 'due_label' => 'Expected close',
        ],
        'activities' => [
            'page' => 'activities', 'route' => 'activities.show',
            'id' => 'activity_id', 'title' => 'subject', 'date' => 'activity_date',
            'label' => 'Activity', 'kpi' => 'My Activities', 'date_label' => 'Scheduled', 'upcoming_only' => true,
            'no_status' => true,
        ],
    ];

    public function __construct(
        private readonly CrmDashboardWidgetCatalog $widgets,
        private readonly CrmPermissionResolver $permissions,
        private readonly CrmDataScope $scopes,
    ) {}

    /**
     * @return array{items:list<array<string,string>>,kpis:list<array<string,mixed>>}
     */
    public function forUser(User $actor): array
    {
        $items = [];
        $kpis = [];
        foreach (self::SOURCES as $table => $config) {
            if (!Route::has($config['route'])
                || !$this->widgets->routeAllowed($actor, $config['route'])) {
                continue;
            }
            // Only audited owner/assignee columns may be used to drive My Work.
            if (!isset(CrmDataScope::SUBJECTS[$table]) || !Schema::hasTable($table)) {
                continue;
            }
            $required = ['user_id', $config['id'], $config['title'], $config['date']];
            if (!($config['no_status'] ?? false)) {
                $required[] = 'status';
            }
            foreach ($required as $column) {
                if (!Schema::hasColumn($table, $column)) {
                    continue 2;
                }
            }

            $query = DB::table($table)
                ->where($table . '.user_id', '=', (string) $actor->getKey());

            if ((bool) config('crm_data_scope.' . $table . '_enabled', false)) {
                $viewPermission = CrmRoleAccessCatalog::key($config['page'], 'view');
                $query = $this->scopes->apply(
                    $query, $actor, $table,
                    $this->permissions->scopes($actor, $viewPermission)
                );
            }

            if (($config['upcoming_only'] ?? false) === true) {
                // Completed/past calendar activities are history, not today's work queue.
                $query->whereDate($table . '.' . $config['date'], '>=', now()->toDateString());
            }

            if (isset($config['statuses'])) {
                $query->whereIn($table . '.status', $config['statuses']);
            }
            if (isset($config['excluded'])) {
                $query->whereNotNull($table . '.status')
                    ->whereRaw('LOWER(TRIM(' . $table . '.status)) NOT IN (?, ?, ?)', $config['excluded']);
            }

            $count = (clone $query)->count();
            $kpis[] = [
                'key' => 'personal.' . $table,
                'label' => $config['kpi'],
                'value' => number_format($count, 0, ',', '.'),
                'count' => (int) $count,
                'active' => $count > 0,
                'hint' => 'Assigned to you',
                'route' => str_replace('.show', '.index', $config['route']),
                'family' => $config['page'],
            ];

            $columns = [
                $table . '.' . $config['id'] . ' AS record_id',
                $table . '.' . $config['title'] . ' AS title',
                $table . '.' . $config['date'] . ' AS sort_at',
            ];
            if (!($config['no_status'] ?? false)) {
                $columns[] = $table . '.status AS status';
            }
            if (isset($config['priority_column']) && Schema::hasColumn($table, $config['priority_column'])) {
                $columns[] = $table . '.' . $config['priority_column'] . ' AS work_priority';
            }
            if (isset($config['due_column']) && Schema::hasColumn($table, $config['due_column'])) {
                $columns[] = $table . '.' . $config['due_column'] . ' AS due_at';
            }
            $rows = (clone $query)->select($columns)
                ->orderByDesc($table . '.' . $config['date'])
                ->limit(4)->get();

            foreach ($rows as $row) {
                $hasDueDate = !empty($row->due_at);
                $displayDate = $hasDueDate ? (string) $row->due_at : (string) $row->sort_at;
                $timestamp = $displayDate === '' ? false : strtotime($displayDate);
                $items[] = [
                    'title' => trim((string) $row->title) ?: $config['label'],
                    'kind' => $config['label'],
                    'status' => (string) ($row->status ?? ''),
                    'priority' => (string) ($row->work_priority ?? ''),
                    'date_label' => $hasDueDate ? ($config['due_label'] ?? 'Due') : $config['date_label'],
                    'display_date' => $timestamp === false ? '' : date('d M Y', $timestamp),
                    'route' => $config['route'],
                    'record_id' => (string) $row->record_id,
                    'sort_at' => (string) $row->sort_at,
                ];
            }
        }

        usort($items, static fn (array $a, array $b): int => strcmp($b['sort_at'], $a['sort_at']));
        return ['items' => array_slice($items, 0, 6), 'kpis' => $kpis];
    }
}

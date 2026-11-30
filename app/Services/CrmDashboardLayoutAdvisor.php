<?php

declare(strict_types=1);

namespace App\Services;

/**
 * D9 — Select compact, permission-aware default dashboard sections.
 *
 * Only *available* sections produced by the server are eligible. This class
 * never reads role names, assigns privileges, creates queries, or returns a
 * client-requested widget absent from the authorized registry.
 *
 * Existing browser layout preferences are NOT overwritten; the client can
 * explicitly restore this recommended arrangement using Reset.
 */
final class CrmDashboardLayoutAdvisor
{
    /**
     * @param array<string,array{label:string,description:string,default:bool}> $available
     * @param array{
     *   active_kpi?:bool,
     *   needs_attention?:bool,
     *   has_assigned_work?:bool,
     *   has_recent_activities?:bool,
     *   active_charts?:list<string>
     * } $signals
     * @return array<string,array{label:string,description:string,default:bool}>
     */
    public static function recommend(array $available, array $signals): array
    {
        $selected = [];

        $add = static function (string $key) use (&$selected, $available): void {
            if (isset($available[$key])) {
                $selected[$key] = true;
            }
        };

        if (($signals['active_kpi'] ?? false) === true) {
            $add('kpi_cards');
        }

        if (($signals['needs_attention'] ?? false) === true
            || ($signals['has_assigned_work'] ?? false) === true) {
            $add('action_center');
        }

        $add('quick_actions');

        // Prefer one useful breakdown per domain. A finance distribution and
        // a customer/sales comparison add distinct insight; a large KPI table
        // or zero-only chart would repeat what is already visible.
        $activeCharts = $signals['active_charts'] ?? [];
        if (!is_array($activeCharts)) {
            $activeCharts = [];
        }
        $chartCount = 0;
        foreach ([
            'workload_donut',
            'finance_chart',
            'sales_comparison',
            'operations_comparison',
            'count_chart',
        ] as $key) {
            if ($chartCount >= 2) {
                break;
            }
            // Generic count bars overlap a specialized comparison or
            // workload composition chart, so use them only as a fallback.
            if ($key === 'count_chart' && $chartCount > 0) {
                continue;
            }
            if (!in_array($key, $activeCharts, true) || !isset($available[$key])) {
                continue;
            }
            $selected[$key] = true;
            $chartCount++;
        }

        $add('announcements');
        if (($signals['has_recent_activities'] ?? false) === true) {
            $add('recent_activities');
        }

        // Compact defaults by design. These remain in Customize and are
        // selectable even when zero or duplicating other widgets.
        $ordered = [];
        foreach (array_keys($selected) as $key) {
            $ordered[$key] = $available[$key];
            $ordered[$key]['default'] = true;
        }
        foreach ($available as $key => $option) {
            if (isset($ordered[$key])) {
                continue;
            }
            $ordered[$key] = $option;
            $ordered[$key]['default'] = false;
        }

        return $ordered;
    }
}

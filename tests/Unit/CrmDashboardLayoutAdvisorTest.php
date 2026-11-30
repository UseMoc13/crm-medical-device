<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\CrmDashboardLayoutAdvisor;
use PHPUnit\Framework\TestCase;

final class CrmDashboardLayoutAdvisorTest extends TestCase
{
    /**
     * @param list<string> $ids
     * @return array<string,array{label:string,description:string,default:bool}>
     */
    private function options(array $ids): array
    {
        $options = [];
        foreach ($ids as $id) {
            $options[$id] = [
                'label' => $id,
                'description' => 'Available in your current access',
                'default' => true,
            ];
        }
        return $options;
    }

    /** @param array<string,array<string,mixed>> $options
     *  @return list<string>
     */
    private function selected(array $options): array
    {
        return array_keys(array_filter($options, static fn (array $widget): bool => $widget['default'] === true));
    }

    public function test_administrator_sees_complementary_metrics_not_all_duplicate_sections(): void
    {
        $available = $this->options([
            'kpi_cards', 'action_center', 'quick_actions', 'all_kpis',
            'module_directory', 'workload_overview', 'finance_chart',
            'sales_comparison', 'operations_comparison', 'count_chart',
            'collection_gauge', 'operational_overview', 'announcements', 'recent_activities',
        ]);
        $recommended = CrmDashboardLayoutAdvisor::recommend($available, [
            'active_kpi' => true,
            'needs_attention' => true,
            'has_assigned_work' => false,
            'has_recent_activities' => true,
            'active_charts' => ['finance_chart', 'sales_comparison', 'operations_comparison', 'count_chart'],
        ]);

        self::assertSame([
            'kpi_cards', 'action_center', 'quick_actions',
            'finance_chart', 'sales_comparison', 'announcements', 'recent_activities',
        ], $this->selected($recommended));
        foreach ([
            'all_kpis', 'module_directory', 'workload_overview',
            'operational_overview', 'collection_gauge', 'operations_comparison',
            'count_chart',
        ] as $duplicate) {
            self::assertFalse($recommended[$duplicate]['default']);
        }
        self::assertCount(count($available), $recommended);
    }

    public function test_sales_and_technician_multi_role_favors_personal_work_and_distinct_chart(): void
    {
        $recommended = CrmDashboardLayoutAdvisor::recommend($this->options([
            'kpi_cards', 'action_center', 'quick_actions', 'workload_donut',
            'sales_comparison', 'operations_comparison', 'announcements',
            'workload_overview', 'all_kpis', 'count_chart',
        ]), [
            'active_kpi' => true,
            'has_assigned_work' => true,
            'active_charts' => ['workload_donut', 'sales_comparison', 'operations_comparison', 'count_chart'],
        ]);

        self::assertSame([
            'kpi_cards', 'action_center', 'quick_actions',
            'workload_donut', 'sales_comparison', 'announcements',
        ], $this->selected($recommended));
        self::assertFalse($recommended['workload_overview']['default']);
    }

    public function test_view_only_custom_role_with_all_zero_tasks_gets_shortcuts_not_empty_panels(): void
    {
        $recommended = CrmDashboardLayoutAdvisor::recommend($this->options([
            'kpi_cards', 'action_center', 'quick_actions', 'workload_overview',
            'count_chart', 'all_kpis', 'recent_activities', 'announcements',
        ]), [
            'active_kpi' => false,
            'needs_attention' => false,
            'has_assigned_work' => false,
            'has_recent_activities' => false,
            'active_charts' => [],
        ]);

        self::assertSame(['quick_actions', 'announcements'], $this->selected($recommended));
        self::assertFalse($recommended['kpi_cards']['default']);
        self::assertFalse($recommended['count_chart']['default']);
        self::assertFalse($recommended['recent_activities']['default']);
    }

    public function test_only_authorized_candidate_ids_are_ever_recommended(): void
    {
        $available = $this->options(['quick_actions', 'announcements', 'count_chart']);
        $recommended = CrmDashboardLayoutAdvisor::recommend($available, [
            'active_kpi' => true,
            'needs_attention' => true,
            'has_assigned_work' => true,
            'active_charts' => ['finance_chart', 'collection_gauge', 'count_chart', 'users.index'],
        ]);

        self::assertSame(['quick_actions', 'count_chart', 'announcements'], $this->selected($recommended));
        self::assertEqualsCanonicalizing(array_keys($available), array_keys($recommended));
        self::assertArrayNotHasKey('finance_chart', $recommended);
    }

    public function test_personal_donut_prevents_redundant_generic_count_chart(): void
    {
        $recommended = CrmDashboardLayoutAdvisor::recommend($this->options([
            'kpi_cards', 'quick_actions', 'workload_donut', 'count_chart', 'announcements',
        ]), [
            'active_kpi' => true,
            'has_assigned_work' => true,
            'active_charts' => ['workload_donut', 'count_chart'],
        ]);

        self::assertTrue($recommended['workload_donut']['default']);
        self::assertFalse($recommended['count_chart']['default']);
    }

    public function test_finance_only_role_uses_finance_distribution_not_duplicate_gauge(): void
    {
        $recommended = CrmDashboardLayoutAdvisor::recommend($this->options([
            'kpi_cards', 'action_center', 'quick_actions',
            'finance_chart', 'collection_gauge', 'operational_overview', 'announcements',
        ]), [
            'active_kpi' => true,
            'needs_attention' => true,
            'active_charts' => ['finance_chart'],
        ]);

        self::assertSame(
            ['kpi_cards', 'action_center', 'quick_actions', 'finance_chart', 'announcements'],
            $this->selected($recommended)
        );
        self::assertFalse($recommended['collection_gauge']['default']);
    }

    public function test_available_metadata_remains_unchanged_except_recommended_default(): void
    {
        $available = $this->options(['quick_actions', 'all_kpis', 'announcements']);
        $recommended = CrmDashboardLayoutAdvisor::recommend($available, []);
        foreach ($recommended as $key => $widget) {
            self::assertSame($available[$key]['label'], $widget['label']);
            self::assertSame($available[$key]['description'], $widget['description']);
            self::assertIsBool($widget['default']);
        }
        self::assertSame(['quick_actions', 'announcements'], $this->selected($recommended));
    }
}

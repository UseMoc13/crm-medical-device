<?php

declare(strict_types=1);

namespace App\Services;

/**
 * D8: Presentation-only charts, derived exclusively from already scoped KPI
 * results, own-assignment counts, and the D4 validated finance read model.
 *
 * This class never queries database tables or infers a permission from role
 * names. Restricted/unavailable/malformed KPI values are never charted.
 */
final class CrmDashboardVisualizations
{
    private const COMPARISONS = [
        'sales_comparison' => [
            'label' => 'Customer & Sales Comparison',
            'caption' => 'Current accessible counts; these are separate categories, not sequential sales-funnel stages.',
            'metrics' => [
                'customers.total' => 'Customers',
                'leads.active' => 'Active Leads',
                'opportunities.total' => 'Opportunities',
            ],
        ],
        'operations_comparison' => [
            'label' => 'Operational Snapshot',
            'caption' => 'Current accessible counts with different operational meanings; values are not additive.',
            'metrics' => [
                'service_tickets.total' => 'Service Tickets',
                'installations.in_progress' => 'Installations In Progress',
                'deliveries.in_transit' => 'Deliveries In Transit',
                'inventory.below_minimum' => 'Low Stock Balances',
                'warranties.expiring_30_days' => 'Warranties Expiring',
            ],
        ],
    ];

    private const PERSONAL_LABELS = [
        'personal.service_tickets' => 'Service Tickets',
        'personal.installations' => 'Installations',
        'personal.maintenance_schedules' => 'Maintenance',
        'personal.leads' => 'Active Leads',
        'personal.opportunities' => 'Opportunities',
        'personal.activities' => 'Upcoming Activities',
    ];

    private const COLORS = [
        '#15966f', '#2f80bc', '#e7a23a', '#8a72c9', '#dd7670', '#6b96a3',
    ];

    /**
     * @param array<string,array<string,mixed>> $metrics Permission-scoped KPI read model
     * @param list<array<string,mixed>> $personal Own/assigned workload counters
     * @param array<string,mixed>|null $finance Validated finance visualization
     * @return array<string,array<string,mixed>>
     */
    public static function build(array $metrics, array $personal, ?array $finance): array
    {
        $result = [];
        foreach (self::COMPARISONS as $name => $definition) {
            $items = [];
            foreach ($definition['metrics'] as $metricId => $label) {
                $metric = $metrics[$metricId] ?? null;
                if (!is_array($metric) || ($metric['status'] ?? null) !== 'visible'
                    || ($metric['unit'] ?? null) !== 'count'
                    || !is_int($metric['value'] ?? null) || $metric['value'] < 0) {
                    continue;
                }
                $items[] = ['label' => $label, 'value' => $metric['value']];
            }

            // A comparison needs at least two independently authorized counts.
            if (count($items) < 2) {
                continue;
            }

            $maximum = max(1, ...array_column($items, 'value'));
            foreach ($items as &$item) {
                $item['height'] = round(100 * $item['value'] / $maximum, 1);
            }
            unset($item);

            $result[$name] = [
                'label' => $definition['label'],
                'caption' => $definition['caption'],
                'items' => $items,
            ];
        }

        $workItems = [];
        $seen = [];
        $total = 0;
        foreach ($personal as $card) {
            if (!is_array($card) || !is_string($card['key'] ?? null)
                || !isset(self::PERSONAL_LABELS[$card['key']])
                || !is_int($card['count'] ?? null) || $card['count'] < 0
                || isset($seen[$card['key']])) {
                continue;
            }
            $seen[$card['key']] = true;
            // Zero values are not donut segments but remain available in
            // the existing optional My Workload Overview section.
            if ($card['count'] === 0) continue;
            $total += $card['count'];
            $workItems[] = [
                'label' => self::PERSONAL_LABELS[$card['key']],
                'count' => $card['count'],
                'color' => self::COLORS[count($workItems) % count(self::COLORS)],
            ];
        }

        if ($total > 0) {
            $gradient = [];
            $end = 0.0;
            foreach ($workItems as $index => &$item) {
                $begin = $end;
                $end = $index === count($workItems) - 1
                    ? 100.0
                    : round($end + (100 * $item['count'] / $total), 3);
                $item['percent'] = round(100 * $item['count'] / $total, 1);
                $gradient[] = sprintf('%s %.3f%% %.3f%%', $item['color'], $begin, $end);
            }
            unset($item);

            $result['workload_donut'] = [
                'label' => 'My Workload Composition',
                'total' => $total,
                'items' => $workItems,
                'gradient' => 'conic-gradient(' . implode(', ', $gradient) . ')',
                'caption' => 'Share of currently counted personal assignments across different CRM work types. This is not a completion rate.',
            ];
        }

        if (is_array($finance)
            && is_numeric($finance['paid_percent'] ?? null)
            && (float) $finance['paid_percent'] >= 0
            && (float) $finance['paid_percent'] <= 100
            && is_array($finance['display'] ?? null)
            && is_string($finance['display']['paid'] ?? null)
            && is_string($finance['display']['invoiced'] ?? null)) {
            // This model must come from CrmDashboardFinanceVisual, which
            // verifies the four corresponding scoped finance aggregates.
            $result['collection_gauge'] = [
                'label' => 'Invoice Collection Rate',
                'percent' => (float) $finance['paid_percent'],
                'paid' => $finance['display']['paid'],
                'invoiced' => $finance['display']['invoiced'],
                'caption' => 'Paid amount as a share of sent and paid invoice value for the selected invoice-date period. Not a company-wide figure unless scope permits it.',
            ];
        }

        return $result;
    }
}

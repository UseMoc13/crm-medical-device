<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Presentation-only comparisons of already authorized snapshot counts.
 * Each displayed value comes from the scoped KPI read model, not a raw table
 * query. Groups are NOT a stage funnel; categories may overlap.
 */
final class CrmDashboardCountCharts
{
    private const GROUPS = [
        'sales' => [
            'label' => 'Customer & Sales',
            'caption' => 'Current permitted counts. Categories are not funnel conversion stages.',
            'metrics' => [
                'customers.total' => 'Customers',
                'leads.active' => 'Active Leads',
                'opportunities.total' => 'Opportunities',
            ],
        ],
        'service' => [
            'label' => 'Service & Warranty',
            'caption' => 'Current counts with different statuses. Values are not additive.',
            'metrics' => [
                'service_tickets.total' => 'Service Tickets',
                'installations.in_progress' => 'Installations in Progress',
                'warranties.expiring_30_days' => 'Warranties Expiring',
            ],
        ],
        'operations' => [
            'label' => 'Delivery & Warehouse',
            'caption' => 'Counts of different operational indicators, not a combined total.',
            'metrics' => [
                'deliveries.in_transit' => 'Deliveries in Transit',
                'inventory.below_minimum' => 'Low Stock Balances',
            ],
        ],
    ];

    /**
     * @param array<string,array<string,mixed>> $metrics
     * @param list<array<string,mixed>> $personal Only owner/assignee-scoped cards
     * @return array<string,array{label:string,caption:string,items:list<array{label:string,value:int,width:float}>}>
     */
    public static function fromMetrics(array $metrics, array $personal = []): array
    {
        $groups = [];
        foreach (self::GROUPS as $name => $definition) {
            $items = [];
            foreach ($definition['metrics'] as $id => $label) {
                $metric = $metrics[$id] ?? null;
                if (!is_array($metric)
                    || ($metric['status'] ?? null) !== 'visible'
                    || ($metric['unit'] ?? null) !== 'count'
                    || !is_int($metric['value'] ?? null)
                    || $metric['value'] < 0) {
                    continue;
                }
                $items[] = ['label' => $label, 'value' => $metric['value']];
            }
            if ($items === []) continue;

            $maxValue = max(1, ...array_column($items, 'value'));
            foreach ($items as &$item) {
                $item['width'] = round($item['value'] * 100 / $maxValue, 1);
            }
            unset($item);

            $groups[$name] = [
                'label' => $definition['label'],
                'caption' => $definition['caption'],
                'items' => $items,
            ];
        }
        // Optional personal comparison is based ONLY on prefiltered
        // user_id owner/assignee counts. Never parse displayed strings.
        $personalLabels = [
            'personal.service_tickets' => 'My Service Tickets',
            'personal.installations' => 'My Installations',
            'personal.maintenance_schedules' => 'My Maintenance',
            'personal.leads' => 'My Active Leads',
            'personal.opportunities' => 'My Opportunities',
            'personal.activities' => 'My Upcoming Activities',
        ];
        $personalItems = [];
        foreach ($personal as $card) {
            if (!is_array($card) || !is_string($card['key'] ?? null)
                || !isset($personalLabels[$card['key']])
                || !is_int($card['count'] ?? null) || $card['count'] < 0) {
                continue;
            }
            $personalItems[] = [
                'label' => $personalLabels[$card['key']],
                'value' => $card['count'],
            ];
        }
        if ($personalItems !== []) {
            $maxPersonal = max(1, ...array_column($personalItems, 'value'));
            foreach ($personalItems as &$item) {
                $item['width'] = round($item['value'] * 100 / $maxPersonal, 1);
            }
            unset($item);
            $groups['personal'] = [
                'label' => 'My Workload',
                'caption' => 'Your own assigned/owned counts. Zero means no matching active personal assignments.',
                'items' => $personalItems,
            ];
        }

        return $groups;
    }
}

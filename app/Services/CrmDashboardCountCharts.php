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
     * @return array<string,array{label:string,caption:string,items:list<array{label:string,value:int,width:float}>}>
     */
    public static function fromMetrics(array $metrics): array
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
        return $groups;
    }
}

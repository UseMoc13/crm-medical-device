<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Route;

/**
 * D4: Operational attention indicators. The source is ONLY the already
 * authorized, data-scope-aware CrmScopedKpiQuery result. Never query global
 * business tables or expose identifiers, names, or free text here.
 *
 * A page's action link is checked independently against the existing route
 * authorization policy. A missing permission is never represented as zero.
 */
final class CrmDashboardAlerts
{
    private const ALERTS = [
        'invoices.overdue' => [
            'label' => 'Overdue invoices',
            'detail' => 'Sent invoices past due date within your selected invoice-date period.',
            'route' => 'invoices.index',
            'unit' => 'IDR',
            'severity' => 'urgent',
        ],
        'inventory.below_minimum' => [
            'label' => 'Inventory below minimum',
            'detail' => 'Product and warehouse balances below their defined minimum.',
            'route' => 'inventories.index',
            'unit' => 'count',
            'severity' => 'warning',
        ],
        'warranties.expiring_30_days' => [
            'label' => 'Warranties expiring soon',
            'detail' => 'Active warranties ending within 30 days.',
            'route' => 'warranties.index',
            'unit' => 'count',
            'severity' => 'warning',
        ],
    ];

    public function __construct(private readonly CrmDashboardWidgetCatalog $widgets) {}

    /** @param array<string,array<string,mixed>> $metrics */
    public function forUser(User $actor, array $metrics): array
    {
        return self::select($metrics, fn (string $route): bool =>
            Route::has($route) && $this->widgets->routeAllowed($actor, $route)
        );
    }

    /**
     * Pure, unit-testable selector for source-authorized metric aggregates.
     * No data is shown if status is restricted/unavailable, value is zero,
     * malformed, negative, or the destination page is not permitted.
     *
     * @param array<string,array<string,mixed>> $metrics
     * @param callable(string):bool $canOpenRoute
     * @return list<array{key:string,label:string,detail:string,value:string,route:string,severity:string}>
     */
    public static function select(array $metrics, callable $canOpenRoute): array
    {
        $alerts = [];

        foreach (self::ALERTS as $key => $config) {
            $metric = $metrics[$key] ?? null;
            if (!is_array($metric) || ($metric['status'] ?? null) !== 'visible'
                || ($metric['unit'] ?? null) !== $config['unit']) {
                continue;
            }

            $value = null;

            if ($config['unit'] === 'count') {
                if (is_int($metric['value'] ?? null) && $metric['value'] > 0) {
                    $value = number_format($metric['value'], 0, ',', '.');
                }
            } elseif ($config['unit'] === 'IDR') {
                $raw = $metric['value'] ?? null;
                if (is_string($raw) && preg_match('/^\d+(?:\.\d+)?$/D', $raw) === 1
                    && preg_match('/[1-9]/', $raw) === 1) {
                    $formatted = CrmDashboardViewData::formatDecimalIdr($raw);
                    if ($formatted !== null) {
                        $value = 'Rp ' . $formatted;
                    }
                }
            }

            if ($value === null || !$canOpenRoute($config['route'])) {
                continue;
            }

            $alerts[] = [
                'key' => $key,
                'label' => $config['label'],
                'detail' => $config['detail'],
                'value' => $value,
                'route' => $config['route'],
                'severity' => $config['severity'],
            ];
        }

        return $alerts;
    }
}

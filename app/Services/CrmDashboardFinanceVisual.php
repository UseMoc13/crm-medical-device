<?php

declare(strict_types=1);

namespace App\Services;

/**
 * D4: Pure finance presentation from the SAME audited KPI query already used
 * on the dashboard. Ratios are visualization-only; currency values remain
 * original DECIMAL strings and no new database reads or grants are performed.
 */
final class CrmDashboardFinanceVisual
{
    /**
     * All four values must be visible and valid for the same scoped period.
     * A partial report must not make missing permissions look like zero values.
     *
     * @param array<string,array<string,mixed>> $metrics
     * @return array<string,mixed>|null
     */
    public static function fromMetrics(array $metrics): ?array
    {
        $ids = [
            'invoiced' => 'invoices.invoiced',
            'paid' => 'invoices.paid',
            'outstanding' => 'invoices.outstanding',
            'overdue' => 'invoices.overdue',
        ];

        $amounts = [];
        $display = [];

        foreach ($ids as $field => $id) {
            $entry = $metrics[$id] ?? null;
            if (!is_array($entry)
                || ($entry['status'] ?? null) !== 'visible'
                || ($entry['unit'] ?? null) !== 'IDR') {
                return null;
            }

            $raw = $entry['value'] ?? null;
            if (!is_string($raw) || preg_match('/^\d+(?:\.\d+)?$/D', $raw) !== 1) {
                return null;
            }

            $formatted = CrmDashboardViewData::formatDecimalIdr($raw);
            if ($formatted === null) {
                return null;
            }

            $numeric = (float) $raw;
            if (!is_finite($numeric) || $numeric < 0) {
                return null;
            }
            $amounts[$field] = $numeric;
            $display[$field] = 'Rp ' . $formatted;
        }

        $total = $amounts['invoiced'];
        if ($total <= 0 || $amounts['paid'] > $total
            || $amounts['outstanding'] > $total
            || $amounts['overdue'] > $amounts['outstanding']) {
            return null;
        }

        // By existing invoice semantics, "invoiced" is Paid + Sent. Bail
        // if invalid source state would make the composed bar misleading.
        if (abs(($amounts['paid'] + $amounts['outstanding']) - $total)
            > max(0.01, $total * 0.000001)) {
            return null;
        }

        $paidPercent = min(100.0, max(0.0, round($amounts['paid'] * 100 / $total, 1)));
        $outstandingPercent = round(100.0 - $paidPercent, 1);
        $overduePercent = $amounts['outstanding'] > 0
            ? min(100.0, max(0.0, round($amounts['overdue'] * 100 / $amounts['outstanding'], 1)))
            : 0.0;

        return [
            'display' => $display,
            'paid_percent' => $paidPercent,
            'outstanding_percent' => $outstandingPercent,
            'overdue_percent' => $overduePercent,
        ];
    }
}

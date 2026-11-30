<?php

declare(strict_types=1);

namespace App\Services;

/**
 * D2: Pure presentation selector. Permissions and row-level visibility have
 * already been checked by the producers; this class never authorizes or
 * expands a query. One active card from each module is preferred before
 * adding second cards from the same module.
 */
final class CrmDashboardCardSelector
{
    private const ATTENTION = [
        'invoices.overdue' => 120,
        'inventory.below_minimum' => 110,
        'warranties.expiring_30_days' => 100,
        'deliveries.in_transit' => 90,
        'installations.in_progress' => 75,
        'service_tickets.total' => 70,
        'leads.active' => 60,
        'opportunities.total' => 55,
        'invoices.outstanding' => 50,
    ];

    /**
     * @param list<array<string,mixed>> $personal
     * @param list<array<string,mixed>> $aggregate
     * @return list<array<string,mixed>>
     */
    public static function select(array $personal, array $aggregate, int $limit = 4): array
    {
        if ($limit <= 0) {
            return [];
        }

        $ranked = [];
        $seenKeys = [];
        foreach (array_merge($personal, $aggregate) as $index => $card) {
            if (!is_array($card) || !is_string($card['key'] ?? null)
                || !is_string($card['route'] ?? null) || !is_string($card['value'] ?? null)) {
                continue;
            }
            if (isset($seenKeys[$card['key']])) {
                continue;
            }
            $seenKeys[$card['key']] = true;
            // active is derived from numeric source values, never guessed from a label.
            $nonzero = ($card['active'] ?? false) === true;
            $personalCard = str_starts_with($card['key'], 'personal.');
            $ranked[] = [
                'card' => $card,
                'index' => $index,
                'family' => strtok($card['route'], '.') ?: $card['route'],
                'score' => ($nonzero ? 1000 : 0)
                    + ($personalCard ? 100 : 0)
                    + (self::ATTENTION[$card['key']] ?? 0),
            ];
        }

        usort($ranked, static function (array $a, array $b): int {
            return ($b['score'] <=> $a['score']) ?: ($a['index'] <=> $b['index']);
        });

        $chosen = [];
        $usedFamilies = [];
        $usedKeys = [];

        // Pass 1: one card per module, so a multi-role user does not get a
        // dashboard full of invoice variants or repeated ticket counts.
        foreach ($ranked as $entry) {
            if (isset($usedFamilies[$entry['family']])) continue;
            $chosen[] = $entry['card'];
            $usedFamilies[$entry['family']] = true;
            $usedKeys[$entry['card']['key']] = true;
            if (count($chosen) >= $limit) return $chosen;
        }

        // Pass 2: roles with access to just one module can fill empty slots
        // with additional authorized metrics from that module.
        foreach ($ranked as $entry) {
            if (isset($usedKeys[$entry['card']['key']])) continue;
            $chosen[] = $entry['card'];
            $usedKeys[$entry['card']['key']] = true;
            if (count($chosen) >= $limit) break;
        }
        return $chosen;
    }
}

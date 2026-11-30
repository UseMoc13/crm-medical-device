<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\CrmDashboardFinanceVisual;
use PHPUnit\Framework\TestCase;

final class CrmDashboardFinanceVisualTest extends TestCase
{
    /** @return array<string,array<string,mixed>> */
    private function valid(): array
    {
        return [
            'invoices.invoiced' => ['status' => 'visible', 'unit' => 'IDR', 'value' => '220800000.00'],
            'invoices.paid' => ['status' => 'visible', 'unit' => 'IDR', 'value' => '130960000.00'],
            'invoices.outstanding' => ['status' => 'visible', 'unit' => 'IDR', 'value' => '89840000.00'],
            'invoices.overdue' => ['status' => 'visible', 'unit' => 'IDR', 'value' => '2000000.00'],
        ];
    }

    public function test_chart_is_built_from_four_visible_consistent_financial_kpis(): void
    {
        $data = CrmDashboardFinanceVisual::fromMetrics($this->valid());

        self::assertNotNull($data);
        self::assertSame('Rp 130.960.000', $data['display']['paid']);
        self::assertSame('Rp 89.840.000', $data['display']['outstanding']);
        self::assertSame('Rp 2.000.000', $data['display']['overdue']);
        self::assertEqualsWithDelta(59.3, $data['paid_percent'], 0.01);
        self::assertEqualsWithDelta(40.7, $data['outstanding_percent'], 0.01);
        self::assertEqualsWithDelta(2.2, $data['overdue_percent'], 0.01);
    }

    public function test_chart_is_not_visible_if_any_one_financial_kpi_is_restricted(): void
    {
        foreach (['invoices.invoiced', 'invoices.paid', 'invoices.outstanding', 'invoices.overdue'] as $key) {
            $metrics = $this->valid();
            $metrics[$key] = ['status' => 'restricted'];
            self::assertNull(CrmDashboardFinanceVisual::fromMetrics($metrics));
        }
    }

    public function test_missing_malformed_and_invalid_source_values_do_not_render_chart(): void
    {
        $missing = $this->valid();
        unset($missing['invoices.overdue']);
        self::assertNull(CrmDashboardFinanceVisual::fromMetrics($missing));

        $nan = $this->valid();
        $nan['invoices.outstanding']['value'] = 'NaN';
        self::assertNull(CrmDashboardFinanceVisual::fromMetrics($nan));

        $negative = $this->valid();
        $negative['invoices.paid']['value'] = '-200.00';
        self::assertNull(CrmDashboardFinanceVisual::fromMetrics($negative));

        $invalidUnit = $this->valid();
        $invalidUnit['invoices.paid']['unit'] = 'count';
        self::assertNull(CrmDashboardFinanceVisual::fromMetrics($invalidUnit));

        $inconsistent = $this->valid();
        $inconsistent['invoices.paid']['value'] = '1000000';
        self::assertNull(CrmDashboardFinanceVisual::fromMetrics($inconsistent));

        $overdueBeyondOutstanding = $this->valid();
        $overdueBeyondOutstanding['invoices.overdue']['value'] = '100000000';
        self::assertNull(CrmDashboardFinanceVisual::fromMetrics($overdueBeyondOutstanding));
    }

    public function test_zero_total_disables_chart_instead_of_dividing_by_zero(): void
    {
        $metrics = [
            'invoices.invoiced' => ['status' => 'visible', 'unit' => 'IDR', 'value' => '0.00'],
            'invoices.paid' => ['status' => 'visible', 'unit' => 'IDR', 'value' => '0.00'],
            'invoices.outstanding' => ['status' => 'visible', 'unit' => 'IDR', 'value' => '0.00'],
            'invoices.overdue' => ['status' => 'visible', 'unit' => 'IDR', 'value' => '0.00'],
        ];
        self::assertNull(CrmDashboardFinanceVisual::fromMetrics($metrics));
    }
}

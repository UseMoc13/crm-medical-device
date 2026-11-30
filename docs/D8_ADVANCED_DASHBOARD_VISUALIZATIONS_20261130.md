# D8 — Advanced Visualizations for Adaptive Dashboard

Date: 2026-11-30
Base: feature/d7-dashboard-fluid-layout-green-widgets
Branch: feature/d8-dashboard-advanced-visualizations
Status: D8 Windows automated QA PASS; screenshot-based Super Admin visual review PASS.
Full live-role browser UAT is still PENDING. Railway production unchanged.

## D8 owner checkpoint — 30 Nov 2026, ~22:44 WIB

Reported from original local worktree, branch `feature/d8-dashboard-advanced-visualizations`:

- `php -l app/Services/CrmDashboardVisualizations.php`: PASS.
- `php -l app/Services/CrmDashboardViewData.php`: PASS.
- `php -l tests/Unit/CrmDashboardVisualizationsTest.php`: PASS.
- `php artisan test --filter=CrmDashboard`: **54 tests PASS, 226 assertions**, including 7 new visualization tests and all SQL-backed role/scope checks.
- `php artisan view:cache`: PASS; `php artisan view:clear`: PASS.
- `php artisan serve`: local dashboard GET requested successfully, with no visible exception in supplied log; service ticket and login/logout routes also requested.
- Owner screenshot shows four new optional charts rendered as expected for Super Admin: Sales vertical bars (Customers 90, Active Leads 75, Opportunities 650), Operational Snapshot (Service Tickets 14, Deliveries In Transit 1, Low Stock 4), Invoice Collection Rate (59.3% paid) and the existing Finance Breakdown.
- `My Workload Composition` is correctly not shown for a Super Admin with zero personal assignments; no fabricated donut segments.
- The screenshot also indicates repeated metrics across KPI Library, top KPI cards, Operational Overview and Finance Breakdown, plus a zero-filled My Workload Overview. These are **UX refinement opportunities**, not observed backend exceptions.

Acceptance interpretation: Automated D8 regression **PASS**; initial Super Admin visual review **PASS**. Browser UAT for all real custom and multi-role combinations, mobile widths, customizer persistence and direct authorization remains **PENDING**, so do not merge to Railway production yet.

Recommended D9: audit default layout, reduce redundant KPI panels, smarter empty-state defaults, and review per-role preferred widgets. Do not add new charts before this UX pass.

## D7 owner evidence
- php artisan test --filter=CrmDashboard: **47 tests PASS, 190 assertions**.
- Blade view:cache and view:clear PASS.
- Super Admin dashboard, Customers, Users routes loaded locally.
- D7 screenshot: balanced two-column layout and all available sections.
- User requested additional visualization types and sections.

## D8: Four new optional visualization sections
All new widgets use the existing Customize Dashboard controls:
Show/Hide, Auto/Left/Right/Full width placement, Up/Down ordering,
account-specific browser persistence, and mobile layout.

1. Customer & Sales Comparison (sales_comparison)
   - Vertical bar chart of current accessible Customers, Active Leads, Opportunities.
   - Requires at least 2 independently visible count metrics.
   - Counts are distinct snapshot measures, NOT a funnel or conversion rate.

2. Operational Snapshot (operations_comparison)
   - Dot plot for accessible Service Tickets, Installations in Progress,
     Deliveries in Transit, Low Stock Balances, Expiring Warranties.
   - Requires 2 or more visible count metrics.
   - Dot positions are scaled to the largest displayed count, not sum or trend.

3. My Workload Composition (workload_donut)
   - Donut for positive owned/assigned counts of tickets, installations,
     maintenance, leads, opportunities and upcoming activities.
   - Only available if a user has positive count(s). Labels show exact counts
     and percentages of the selected distinct work categories.
   - NEVER a completion rate or company-wide performance indicator.

4. Invoice Collection Rate (collection_gauge)
   - Circular gauge showing Paid / Invoiced based on the already-validated
     four finance KPI values and the selected invoice-date period.
   - Available only with explicitly visible and consistent Finance values.
   - Captions clarify that the result follows the viewer's data scope.

## Security, accounting and compatibility
- The visualization builder makes NO new business-table queries.
- Source metrics must have status visible, unit count, valid nonnegative integer.
- Restricted, missing, malformed, negative, or wrong-unit data never appears.
- Personal donut uses only already user_id-scoped CrmDashboardWorkQuery counts;
  duplicate, unknown or malformed sources are ignored.
- Finance gauge only receives CrmDashboardFinanceVisual's previously checked
  scoped values, never arbitrary invoice records.
- Existing custom/multi-role permission resolver and dashboard work filters remain.
- Browser preferences cannot grant widget access. Only the server constructs
  eligible sections and values.
- No fictitious time-series chart: current count snapshots cannot establish
  month-to-month trends.
- No migrations, database writes, seeders, or Railway deployment.

## Files
- app/Services/CrmDashboardVisualizations.php — new pure chart builder.
- app/Services/CrmDashboardViewData.php — widget availability/read model.
- resources/views/dashboard/index.blade.php — four charts + responsive CSS.
- tests/Unit/CrmDashboardVisualizationsTest.php — 7 chart validation tests.
- tests/Feature/CrmDashboardRoleScopeIntegrationTest.php — SQL-based access tests.

## Static verification already performed
- All 4 new widget identifiers are unique and present in the Blade view.
- Both JavaScript blocks parse with the inline server binding stubbed.
- Counts of opening/closing HTML div/section/form and Blade if/foreach agree.
- PHP tests have not run on Windows for this branch yet.

## Windows commands — ORIGINAL DEVELOPMENT WORKTREE

Stop the dev server with Ctrl+C, then:

    cd "C:\Users\William\Desktop\crm-medical-device"
    git status --short --branch
    git fetch origin
    git switch --track origin/feature/d8-dashboard-advanced-visualizations

    php -l .\app\Services\CrmDashboardVisualizations.php
    php -l .\app\Services\CrmDashboardViewData.php
    php -l .\tests\Unit\CrmDashboardVisualizationsTest.php
    php -l .\tests\Feature\CrmDashboardRoleScopeIntegrationTest.php

    php artisan test --filter=CrmDashboard
    php artisan view:cache
    php artisan view:clear
    php artisan serve

No migration or seeder is needed. Do NOT test with Railway PostgresReview.

## Manual QA for D8
1. Open Customize Dashboard, click Show All if new widgets aren't visible.
2. Super Admin: new Sales/Operations comparisons match KPI Library values.
3. Finance: gauge Paid % matches existing Finance Breakdown and updates
   when invoice_period changes; non-finance counts stay unchanged.
4. Custom Role with only Leads view: Sales/Operations comparisons and Finance
   gauge remain unavailable; personal donut only when own count > 0.
5. Technician/Delivery/Warehouse/Multi-Role: charts include only authorized
   indicators; no unauthorized invoice/customer totals appear.
6. Verify Position Auto/Left/Right/Full width, Up/Down, browser refresh.
7. Check 1440, 1024, 768, 375px; keyboard focus, link navigation, carousel,
   green buttons and sidebar.
8. If no personal assignments exist, donut is not offered, rather than
   fabricating a 0% pie.

D8 remains pending local PHP tests and full browser UAT before release merge.

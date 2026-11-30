# D2 — Smart KPI Prioritization and Activity Readability

Date: 2026-11-30
Base: feature/d1-adaptive-dashboard-permission-widgets
Branch: feature/d2-adaptive-dashboard-kpi-priority
Status: implementation committed; Windows QA / manual UAT pending; production unchanged.

## Verified user evidence for D1
- PHP syntax check passed for D1 dashboard services.
- 4 CrmDashboardWidgetCatalogTest unit tests / 13 assertions passed.
- Blade cache and clear passed.
- Dashboard rendered for Super Admin with authorized operational metrics.
- Screenshot revealed 4 ZERO assigned/owned KPI cards at the top while substantial authorized operational numbers existed below.

## D2 changes
- Add CrmDashboardCardSelector (pure value-neutral selector; NOT an authorization mechanism).
- Mark KPI and personal work cards with an explicit active boolean computed from validated numeric source values; formatted numbers and strings never drive permission checks.
- Choose up to 4 KPI cards using tiers:
  1. Nonzero KPIs from distinct modules, prioritizing actionable indicators.
  2. Remaining nonzero KPIs within already-represented modules.
  3. Zero KPIs from other modules.
  4. Remaining zero KPIs as fallback.
- Personal nonzero assignments outrank a global nonzero count from the same module.
- Multi-role and custom-role compatibility remains permission-based; duplicate KPI IDs are suppressed.
- Keep the existing CrmScopedKpiQuery metric visibility and data_scope restrictions unchanged.
- Split Recent Activities title and description into readable, separated lines; no UI layout/sidebar rewrite.
- Add pure unit test scenarios for Super Admin zero-personal/nonzero-global, personal-vs-global preference, Finance-only, multi-role dedup, and zero fallback.
- Extend existing metric tests with numeric zero/nonzero checks.

## Runtime verification (ORIGINAL development directory, NOT release worktree)
Use a fresh terminal without Railway SSH database environment variables.

    cd "C:\Users\William\Desktop\crm-medical-device"
    git status --short --branch
    git fetch origin
    git switch --track origin/feature/d2-adaptive-dashboard-kpi-priority
    php -l .\app\Services\CrmDashboardCardSelector.php
    php -l .\app\Services\CrmDashboardWidgetCatalog.php
    php -l .\app\Services\CrmDashboardWorkQuery.php
    php -l .\app\Services\CrmDashboardViewData.php
    php -l .\tests\Unit\CrmDashboardCardSelectorTest.php
    php -l .\tests\Unit\CrmDashboardWidgetCatalogTest.php
    php artisan test --filter=CrmDashboardCardSelectorTest
    php artisan test --filter=CrmDashboardWidgetCatalogTest
    php artisan view:cache
    php artisan view:clear

Stop php artisan serve with Ctrl+C before switching branches; restart after tests.
Existing untracked tools/ in the development directory is NOT related to D2; leave it untouched.

## Manual local QA checklist
1. Super Admin: dashboard top cards prioritize nonzero allowed operational metrics rather than four zero assignment cards; finance metrics only if their permission is granted.
2. Sales: nonzero personal Leads/Opportunities precede aggregate totals for the same module; no unauthorized Finance or admin shortcuts.
3. Technician: assigned tickets/installations/maintenance take precedence if they have records; no unauthorized sales data.
4. Finance-only: permitted invoice metrics may fill all four cards rather than leaving three slots blank.
5. Multi-role: no duplicated KPI ID and no role-name switch; remove permission and refresh to confirm access disappears.
6. Custom role: effective permission and explicit data_scope still determine visibility, no invented global fallback.
7. Recent Activities: title and description appear on separate lines; long text wraps and clips cleanly.
8. Desktop/mobile widths: sidebar, announcements, and navigation remain functional.

## Security and deployment
NO migrations, NO seeders, NO table modifications, NO Railway branch switch.
User acceptance and real UAT remain required before merging to release.

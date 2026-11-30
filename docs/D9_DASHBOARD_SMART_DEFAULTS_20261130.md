# D9 — Adaptive Dashboard UX Refinement / Smart Defaults

Date: 2026-11-30
Base: feature/d8-dashboard-advanced-visualizations
Branch: feature/d9-dashboard-smart-defaults-ux
Status: Windows D9 automated QA PASS (2026-11-30, 23:03 WIB); live cross-role browser UAT PENDING. Railway unchanged.

## D9 owner checkpoint — 2026-11-30, 23:03–23:05 WIB

The owner ran these commands in the ORIGINAL development worktree:
- Checked out \`feature/d9-dashboard-smart-defaults-ux\` successfully.
- PHP lint for \`CrmDashboardLayoutAdvisor.php\`, \`CrmDashboardViewData.php\`, and \`CrmDashboardLayoutAdvisorTest.php\`: PASS.
- \`php artisan test --filter=CrmDashboard\`: **61 tests PASS, 273 assertions** (18.78s).
- \`php artisan view:cache\` and \`php artisan view:clear\`: PASS.
- \`php artisan serve\`: started at http://127.0.0.1:8000; dashboard GET and announcement detail loaded; no visible exception in supplied log.
- The owner explicitly reported "sudah aman" and requested the next milestone.

Acceptance scope: D9 automated QA PASS; initial local navigation reported stable. **Do not treat this as browser-level UAT of all real roles or production release acceptance.**

## D8 owner checkpoint

- D8 branch Windows automated QA: **54/54 passed, 226 assertions**.
- \`php artisan view:cache\` and \`php artisan view:clear\` passed.
- Super Admin screenshot confirmed visualizations, responsive two-column layout, preserved green buttons, invoice period filter and Customize Dashboard.
- Improvement identified: simultaneously displayed KPI Cards, KPI Library, Operational Overview and chart summaries repeat figures; zero-only Workload Overview is distracting for an unassigned Super Admin.

## D9 objectives

Recommend a compact, task-first dashboard without hardcoding Sales, Technician, Finance, Warehouse or other role names. Multi-role/custom-role grants and effective data_scope still determine which widgets *exist*.

## Implemented

1. \`CrmDashboardLayoutAdvisor\` pure service:
   - Input is the **authorized widget registry** plus nonzero/attention/assignment/activity signals from the existing scoped read model.
   - Recommended default order is: positive KPI cards, actionable Action Center, permitted Quick Actions, up to TWO distinct useful chart sections, Announcements, visible Recent Activities.
   - Chart preference: personal Workload Composition; validated Finance Breakdown; accessible Sales Comparison; accessible Operational Snapshot; generic Metrics Chart fallback.
   - Generic count bar chart never defaults ON beside another specialized chart when it duplicates the same counts.
   - Excludes zero-only dashboard KPI panels and empty Action Center from the initial arrangement, but they remain in Customize.
   - KPI Library, Module Directory, Workload Overview, Operational Overview, Finance Collection Gauge remain AVAILABLE but default OFF to avoid duplicate counts. Every one can be enabled manually.
   - Chart groups with all zero counts are not recommended. No invented synthetic values or trend series.
   - At no point does this use \`role_name\` or create grants, queries, or permissions.
2. \`CrmDashboardViewData\`:
   - Supplies actual effective scoped signals to the advisor and reorders existing authorized options for recommended display and Reset ordering.
   - Preserves every existing widget, route, chart source, data scope, and invoice period semantics.
3. Dashboard Customize:
   - Recommended items are clearly labeled.
   - Reset button text is now **Use Recommended**. It applies the recommended widget visibility/order and resets widget placement to defaults.
   - Existing per-account browser preferences from D7–D8 remain unchanged until users explicitly choose Use Recommended. This avoids silently changing manual layouts during upgrade.
4. Regression:
   - New \`CrmDashboardLayoutAdvisorTest\` for Super Admin, multi-role, view-only/zero-work roles, Finance-only, duplicate chart suppression, authorized-only selection and metadata preservation.
   - SQL-backed \`CrmDashboardRoleScopeIntegrationTest\` extended for real-role model composition, absence of invoice/admin data in custom view-only roles, and Finance recommended widgets.

## Security and compatibility

- Every recommended key must already exist in \`dashboardWidgetOptions\`, which is populated by the existing permission and data-scope-aware read model.
- Client preferences may affect only presentation. Recommending/activating a widget cannot authorize a route or a restricted KPI.
- No role-name branching or implicit \`all\` scope.
- No migrations, seeders, new business SQL, password changes or Railway deployment.
- Chart section eligibility stays subject to each underlying metric being visible and valid.
- Preferences are saved **per user in that browser**. A role change removes unavailable widgets server-side even if a past browser preference lists them.

## Files

- app/Services/CrmDashboardLayoutAdvisor.php — new recommendation logic.
- app/Services/CrmDashboardViewData.php — permission-scoped signals + recommendation integration.
- resources/views/dashboard/index.blade.php — Recommended labels and one-click Use Recommended.
- tests/Unit/CrmDashboardLayoutAdvisorTest.php — pure recommendation regression tests.
- tests/Feature/CrmDashboardRoleScopeIntegrationTest.php — database-backed role/scope recommendation checks.
- docs/D9_DASHBOARD_SMART_DEFAULTS_20261130.md — this checkpoint.

## Windows verification — ORIGINAL DEVELOPMENT WORKTREE

Stop \`php artisan serve\` using Ctrl+C, then open a new PowerShell session.
Do not run from the Railway deployment worktree, and ensure no environment
variables from your PostgresReview seeding terminal remain:

    cd "C:\Users\William\Desktop\crm-medical-device"
    git status --short --branch
    git fetch origin
    git switch --track origin/feature/d9-dashboard-smart-defaults-ux

    php -l .\app\Services\CrmDashboardLayoutAdvisor.php
    php -l .\app\Services\CrmDashboardViewData.php
    php -l .\tests\Unit\CrmDashboardLayoutAdvisorTest.php
    php -l .\tests\Feature\CrmDashboardRoleScopeIntegrationTest.php

    php artisan test --filter=CrmDashboard
    php artisan view:cache
    php artisan view:clear
    php artisan serve

If the D9 branch already exists locally, use \`git switch feature/d9-dashboard-smart-defaults-ux\`. Do not delete the previously untracked \`tools/\` directory.

## Manual acceptance

1. With Super Admin using existing D8 layout, Customize -> **Use Recommended**. Confirm KPI Cards, alerts, Quick Actions, Finance Breakdown, and a complementary Sales comparison show; KPI Library and Operational Overview remain available but not displayed.
2. Verify there are no empty My Workload Overview panels in default view for an unassigned Super Admin.
3. Show All -> check that every authorized widget is still available. Use Recommended again -> defaults restored.
4. Change positions Left/Right/Full, move Up/Down, refresh: custom layout persists. Use Recommended resets it. Note old saved choices are deliberately respected until reset.
5. For custom William Only with no tasks, Use Recommended should favor Quick Actions and Announcements rather than three zero KPI cards and an empty Action Center. Zero widgets remain opt-in.
6. When a Lead or Service Ticket is assigned to the account, check that positive personal workload cards and appropriate eligible chart options become recommended upon Reset (without reassigning anything).
7. For Finance-only, verify the finance chart is recommended while redundant Collection Gauge/Operational Overview are off. Changing invoice date filter preserves the semantics of existing KPIs.
8. For Multi-Role + Custom Role, no unauthorized chart, metric, or navigation appears after Show All or role grant changes; direct URL denial remains enforced by backend.
9. Verify keyboard navigation, action links, responsive widths 1440/1024/768/375px, announcement carousel, and green \`#15966f\` buttons.
10. Test JS disabled: server-rendered fallback remains usable.

## Release gates

D8 automated acceptance: PASS 54/54, 226 assertions.
D9 automated tests: **PASS 61/61, 273 assertions** (owner Windows, 2026-11-30).
D9 multi-role/custom-role LIVE browser UAT and full regression remain **PENDING**.
No production Railway merge until test evidence and owner approval.

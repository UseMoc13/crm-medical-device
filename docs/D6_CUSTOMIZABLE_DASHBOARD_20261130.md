# D6 — Customizable Dashboard, Scoped Charts and Invoice Period Filters

Date: 2026-11-30
Base: feature/d5-dashboard-multirole-scope-regression
Branch: feature/d6-dashboard-personal-widgets-charts
Status: Implementation committed to GitHub. PHP/Blade/Windows manual UAT NOT YET RUN. Railway production UNCHANGED.

## Why
The owner reviewed the dashboard with a restricted "William Only" custom role:
- Personal cards display "My Active Leads 0", "My Opportunities 0", "My Activities 0".
- Action Center and Recent Activities are empty because no matching assigned work exists.
- Quick Actions work, but dashboard is visually sparse.
- Request: optional widget sections, remove/add sections, additional diagrams, filters, personalization for Multi-Role/Custom Role.

## Implemented

1. A **Customize Dashboard** button opens a checklist of the server-authorized sections:
   - KPI Cards, Action Center, Quick Actions, Metrics Chart, Finance Chart,
     Operational Overview, Announcements, Recent Activities.
   - Only sections available under the current effective permissions and
     existing source data contract appear. Unavailable sections cannot be
     forced into the DOM by client preferences.
   - Show All / Hide All / Reset buttons.
   - Preferences persist via browser localStorage scoped by a SHA256 hash of
     the authenticated user ID. Only section IDs and the selected chart
     category are stored; no CRM records, metrics, names, credentials, or
     patient/customer data are stored in localStorage.
   - This is **per account + per browser**, NOT synced across devices.
   - If localStorage is blocked, changes work for the page only.
   - A role/permission change is evaluated server-side at every page load;
     old stored choices can never grant a widget that is unauthorized now.
2. Current count-comparison chart:
   - Customer & Sales: Customers, Active Leads, Opportunities.
   - Service & Warranty: Service Tickets, Installations in Progress,
     Expiring Warranties.
   - Delivery & Warehouse: Deliveries in Transit, Low Stock Balances.
   - My Workload: owner's personal leads, opportunities, activities, or
     assigned tickets/installations/maintenance as currently permitted.
   - Chart group dropdown shows only groups for which the server returned
     validated, visible counts. Bar lengths are relative to that group's
     largest value; metrics with different meanings are NOT added together
     and no fake time series/funnel/percentages are invented.
   - "My Workload" is available even when aggregate data_scope is absent.
     It is hidden by default if all eligible groups have only zero values.
3. Standalone finance chart:
   - Existing verified Paid/Outstanding distribution is now an
     independent customizable widget.
   - Chart-mode buttons switch between Stacked and Donut views. The
     donut segments are legitimate shares of Total Invoiced because
     source validation requires Invoiced = Paid + Outstanding.
   - Selected chart mode persists per account/browser.
   - It only exists when all four authorized and consistent invoice metrics
     pass the previous D4 guard; "Overdue" is a SUBSET of Outstanding.
4. Invoice period filter at the top:
   - Year to date (default), Month to date, Last 30 days, Last 12 months.
   - Whitelisted input; invalid values safely fall back to Year to date.
   - Filters only financial metrics by **invoice_date**; stock/lead/ticket
     snapshot counts remain current as of today. Invoice overdue means
     past due *within selected invoice-date period*, not all historical debts.
   - Filter controls only appear with authorized invoice metrics.
5. Recent Activities widget is omitted server-side when Activities view
   is not authorized, instead of showing a misleading empty pane.
6. An empty Action Center is now optional but hidden by default. A newly
   authorized, non-empty Action Center appears by default.
   Recent Activities is likewise hidden by default when the user has the
   page permission but no visible records, and can be re-added from Customize.
7. The finance chart may be shown as Stacked or Donut; both use the same
   authorized Paid/Outstanding ratio and never introduce a new data query.

## Files
- app/Services/CrmDashboardPeriod.php
- app/Services/CrmDashboardCountCharts.php
- app/Services/CrmDashboardViewData.php
- app/Services/CrmDashboardWorkQuery.php
- app/Services/CrmDashboardWidgetCatalog.php (period wording only)
- app/Services/CrmDashboardAlerts.php (period wording only)
- resources/views/dashboard/index.blade.php
- tests/Unit/CrmDashboardPeriodTest.php
- tests/Unit/CrmDashboardCountChartsTest.php
- tests/Feature/CrmDashboardRoleScopeIntegrationTest.php (finance period + scope regression)

No migrations, DB writes, new permission grants, credential changes, or Railway deployment.

## Windows test instructions — ORIGINAL development directory

Stop php artisan serve (Ctrl+C), then in a fresh PowerShell without Railway
PostgresReview overrides:

    cd "C:\Users\William\Desktop\crm-medical-device"
    git status --short --branch
    git fetch origin
    git switch --track origin/feature/d6-dashboard-personal-widgets-charts

    php -l .\app\Services\CrmDashboardPeriod.php
    php -l .\app\Services\CrmDashboardCountCharts.php
    php -l .\app\Services\CrmDashboardViewData.php
    php -l .\app\Services\CrmDashboardWorkQuery.php
    php -l .\tests\Unit\CrmDashboardPeriodTest.php
    php -l .\tests\Unit\CrmDashboardCountChartsTest.php
    php -l .\tests\Feature\CrmDashboardRoleScopeIntegrationTest.php

    php artisan test --filter=CrmDashboard
    php artisan view:cache
    php artisan view:clear
    php artisan serve

If branch already exists in this worktree, simply git switch to its local
name. Do NOT delete or overwrite any untracked tools/ directory.

## Manual UAT
1. Login as a custom role with only personal leads or activities; Customize
   Dashboard must offer My Workload (via Metrics Chart) but NOT restricted
   corporate finance/warehouse/service data. Zero work must stay zero.
2. Toggle Action Center off, show Metrics Chart, hide Quick Actions, refresh:
   preferences persist only in this browser/account. Reset must restore
   defaults. Show All / Hide All must work and not break the header.
3. Switch login users in same browser; preferences must not bleed between IDs.
   Remove/revoke a role grant: the corresponding widget must disappear
   server-side even if old localStorage still marks it visible.
4. With Super Admin access: filter Finance to Month to date; Paid, Outstanding,
   Overdue, Finance Chart and invoice-related KPI should match same invoice
   date filter. Verify non-financial snapshot metrics do not change.
5. Try "Last 30 days", "Last 12 months", and malformed URL query such as
   ?invoice_period[]=all (must fall back to Year to date).
6. Switch Metrics Chart categories; only authorized count categories appear.
   Compare labels against module list counts; chart bars are relative to
   per-chart max, NOT percentage of all CRM data.
7. Finance-less Technician/Custom role must not see Finance Chart or Invoice
   filter. Announcements only shows published announcements.
8. Test narrow widths (1440/1024/375px), keyboard focus, real links, sidebar,
   carousel autoplay, toast behavior, and filter form navigation.
9. Validate in local/staging database. Do NOT run migration/seed, change role
   scopes, or apply any new branch to Railway until owner accepts UAT.

## Release gating
The prior D5 automated checkpoint was PASS 35/35, 135 assertions. D6 adds
new code and tests, so D6 has NO PASS claim until Windows owner tests run.
Full live-role browser UAT is still a separate release requirement.

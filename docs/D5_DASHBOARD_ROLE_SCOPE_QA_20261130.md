# D5 — Adaptive Dashboard Cross-Role & Data-Scope Regression

Date: 2026-11-30
Base: feature/d4-dashboard-attention-center
Branch: feature/d5-dashboard-multirole-scope-regression
Status: D5 automated QA PASS on owner Windows (2026-11-30, 21:42 WIB); manual cross-role browser UAT PENDING.
Production Railway remains untouched. This is NOT a production acceptance claim.

## D5 Owner QA Checkpoint — 2026-11-30

Evidence supplied by owner, from the original development worktree at C:\Users\William\Desktop\crm-medical-device:

- Branch checked out: feature/d5-dashboard-multirole-scope-regression.
- SQLite PDO extension available (`pdo_sqlite`).
- `php -l tests/Feature/CrmDashboardRoleScopeIntegrationTest.php`: PASS.
- `php -l app/Services/CrmDashboardWidgetCatalog.php`: PASS.
- `php artisan test --filter=CrmDashboardRoleScopeIntegrationTest`: **11 tests PASS / 68 assertions**, includes real SQL-backed simulated multi-role, custom role, finance, branch scope, and permission revocation.
- `php artisan test --filter=CrmDashboard`: **35 tests PASS / 135 assertions**, including the 11 integration tests.
- `php artisan view:cache`: PASS; `php artisan view:clear`: PASS.
- `php artisan serve`: local HTTP server started successfully; dashboard GET rendered (21:42 WIB), no visible exception in supplied terminal output.
- Supplied screenshot shows Super Admin dashboard unchanged from D4, including top KPIs, overdue and low-stock alerts, Quick Actions, Announcements, Recent Activities, and finance breakdown. This is expected: D5 focuses on integration/security regression and view-only shortcuts, not a dashboard redesign.

Scope of evidence: the in-memory SQL regression validates business permission and data-scope logic, not a full browser session for each real role. The image only demonstrates Super Admin. No dedicated Sales/Technician/Warehouse/Delivery/Finance/Custom Role browser acceptance evidence yet, and no direct-URL authorization UAT evidence yet.

**Gate G1: PASS for D5-specific tests, PHP syntax, Blade compilation.**
**Gates G2–G5: PENDING.** Do not merge into production or call the dashboard universally UAT-accepted.

## Owner evidence before D5

D4 screenshot and commands from owner:
- 24/24 dashboard unit tests PASS (67 assertions).
- PHP lint checks for Alert, FinanceVisual, DashboardViewData PASS.
- Blade cache/clear PASS, live local Dashboard rendering shown.
- Super Admin displayed priority alerts for overdue invoices (Rp 2,000,000)
  and four inventory balance rows below minimum.
- Invoice visualization showed Paid (Rp 130,960,000) and Outstanding
  (Rp 89,840,000), with overdue (Rp 2,000,000) correctly a subset.
- Quick Actions and announcements/recent activities rendered.
- No evidence yet of live Sales/Technician/Finance/Warehouse/Delivery login UAT
  nor live multi-role/custom-role UAT; isolated tests cannot replace it.

## D5 additions

1. tests/Feature/CrmDashboardRoleScopeIntegrationTest.php:
   - Laravel test app + SQL-backed role_permissions/user_roles tables,
     minimal business tables and representative synthetic records.
   - Tests a new custom role with own-scoped leads; validates aggregate,
     ViewData composition, My Work and read-only link.
   - Tests Sales + Technician multi-role union: lead owner scope + ticket
     assignee scope; denies Finance and no finance chart.
   - Tests null data scope: aggregate is restricted; with an opt-in data-scope
     pilot enabled, My Work also suppresses unscoped records.
   - Tests role permission revocation, including immediate removal from
     shortcuts, KPI and My Work.
   - Tests branch-scope exclusion of other branches and unassigned records.
   - Tests that a forged role name Super Admin is NOT privileged without
     is_system=true.
   - Tests Finance with no scope versus explicit all scope; only the latter
     reveals overdue KPI, finance chart and authorized alert.
   - Tests Warehouse low stock, Delivery in-transit count, and an
     announcements-only custom role with no business KPI.
2. Adds read-only navigation for Leads, Opportunities, Quotations and
   Warranties to the existing permission-checked Quick Action catalog.
   A user who can VIEW but cannot CREATE now has usable index shortcuts.
   No route is exposed without the existing permission policy.
3. No changes to CRM database, migrations, seeders, permission grants,
   login configuration, credentials, or Railway deployment.

## Safety of integration tests — IMPORTANT

The new suite creates tables only in an isolated SQLite :memory: connection
and refuses ANY test schema writes unless BOTH conditions are true:
- DB driver === sqlite
- connected database name === :memory:

Do not remove or bypass the guard. If the test reports a database safety
refusal, use a FRESH PowerShell terminal with testing configuration, not a
PostgresReview SSH tunnel, and DO NOT change the test to allow PostgreSQL.
This test does not need to load any real CRM records or user credentials.

## Windows PowerShell: verify from ORIGINAL development worktree

Stop php artisan serve (Ctrl+C), then open a fresh PowerShell terminal:

    cd "C:\Users\William\Desktop\crm-medical-device"
    git status --short --branch
    git fetch origin
    git switch --track origin/feature/d5-dashboard-multirole-scope-regression

    php -m | findstr /i "pdo_sqlite sqlite3"
    php -l .\tests\Feature\CrmDashboardRoleScopeIntegrationTest.php
    php -l .\app\Services\CrmDashboardWidgetCatalog.php

    php artisan test --filter=CrmDashboardRoleScopeIntegrationTest
    php artisan test --filter=CrmDashboardAlertsTest
    php artisan test --filter=CrmDashboardFinanceVisualTest
    php artisan test --filter=CrmDashboardQuickLinkPriorityTest
    php artisan test --filter=CrmDashboardCardSelectorTest
    php artisan test --filter=CrmDashboardWidgetCatalogTest

    php artisan view:cache
    php artisan view:clear

The isolated tests should not require migrate, seed, or env edits to the
development database. Retain any untracked tools/ directory as-is.

## Manual UAT matrix — LOCAL/STAGING ONLY

| Viewer | Expected content | Must NOT appear |
|---|---|---|
| Super Admin | Relevant top metrics, Action Center, permitted broad shortcuts | Unrelated duplicate cards or fake work assignments |
| Sales | Own leads/opportunities, permitted sales shortcuts | Finance invoice totals, Users/Roles admin |
| Technician | Assigned service tickets and installation/maintenance (when assigned) | Sales data without separately granted permission |
| Warehouse | Authorized low-stock inventory KPI/alert | Invoice/customer records without permission |
| Delivery Staff | In-transit delivery KPI and Delivery shortcut | Finance chart without separate grant |
| Finance | Paid/Outstanding breakdown and overdue alert if all four finance metrics visible | Service/Inventory shortcuts without permission |
| Announcements-only custom role | Announcement Management shortcut and public announcements | Business KPI, financial alert, user admin |
| Mixed Sales + Technician | Union of eligible shortcuts and own/assigned records without duplicates | Finance if not granted |
| Custom View-only Sales | Leads or Opportunities index navigation | New Lead/Opportunity without create grant |
| Role without explicit data_scope | No restricted aggregate disclosures | Fake zero-as-authorized metric or company-wide global count |

Additional checks:
- Removing view permission must remove KPI and shortcut on refresh; direct URL
  must also be denied by existing server middleware.
- Row-scope pilot flag tests must use a disposable local/staging database,
  never the production PostgresReview.
- A user with no assignments should see operational alerts only if its
  relevant metrics are explicitly accessible; empty state is not a statement
  that the organization has no issues.
- Test 1440px/1024px/375px widths, keyboard focus, linked work record detail,
  announcement carousel, toast, sidebar, and browser back navigation.
- Do not publish the Super Admin password or copy synthetic demo password to
  public discussion; use a dedicated least-privilege test account.

## Gates before release merge

G1. All unit + new SQL integration tests PASS, PHP lint and Blade compile PASS.
G2. All roles in manual matrix tested on an isolated local/staging environment,
    especially real multi-role and custom-role users.
G3. Confirm dashboard metrics match their source module list for the same scope,
    date and status conventions.
G4. Review any role/data-scope changes with the supervisor.
G5. Preserve the working Railway production branch and backup strategy; do
    a controlled release merge only after owner acceptance.

If G1-G5 are not met, D5 is NOT final-accepted and deployment is deferred.

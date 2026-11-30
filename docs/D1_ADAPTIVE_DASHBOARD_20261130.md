# D1 — Adaptive Dashboard (permission + multi-role)

Date: 2026-11-30
Base: release/crm-railway-review
Branch: feature/d1-adaptive-dashboard-permission-widgets
Status: source committed; Windows/Laravel runtime UAT still pending.

## Goal
Replace the fixed customer/lead/opportunity/ticket cards and Sales Overview panel with one permission-adaptive workspace for arbitrary custom roles and multi-role memberships.

## Changes
- CrmDashboardWidgetCatalog: shortcuts require managed CrmRouteAuthorizationPolicy and all effective permission grants. User management stays Super-Admin-only.
- CrmDashboardWorkQuery: My Work lists/counts read only audited user_id owner/assignee columns. Opt-in row scope is applied if enabled.
- CrmDashboardViewData: personal KPI cards plus existing explicitly visible CrmScopedKpiQuery aggregate metrics; four cards maximum, duplicate families suppressed.
- Dashboard Blade: adaptive KPIs, My Work, Quick Actions, existing announcements/activities retained. Non-functional Export/New Activity placeholder buttons removed.
- Unit tests: custom role, combined multi-role, Super-Admin protected page, filtering restricted/malformed metrics.

## Security
- The dashboard does not grant permissions. Real endpoints keep their existing middleware authorization.
- Each My Work record is filtered to current user_id; no arbitrary shared data.
- If a row-scope pilot is enabled, its permissions/scopes further restrict the personal query.
- Missing/null data_scope never grants all-access KPI visibility.
- Widget visibility never depends on role_name or primary role. Multi-role is the effective union.
- No migrations, permission seeding, or write operations.

## Deferred
- Team-wide KPI views require explicit audited data_scope grant, not an inferred all scope.
- Delivery and invoice have no audited user_id assignee: shortcut/global KPI only, not My Work.
- User-customized widget order, more alerts, and charts are future milestones.

## Verification — Windows / PowerShell
Start a NEW PowerShell terminal in the ORIGINAL development directory; avoid old Railway DB_PASSWORD and DB_URL overrides. If the feature branch is already checked out there, do not run git switch again.

    cd "C:\Users\William\Desktop\crm-medical-device"
    git status --short --branch
    git fetch origin
    php -l .\app\Services\CrmDashboardWidgetCatalog.php
    php -l .\app\Services\CrmDashboardWorkQuery.php
    php -l .\app\Services\CrmDashboardViewData.php
    php -l .\tests\Unit\CrmDashboardWidgetCatalogTest.php
    php artisan test --filter=CrmDashboardWidgetCatalogTest
    php artisan view:cache
    php artisan view:clear

No migrations or seeders are needed for D1.

## Manual QA (local review environment only)
1. Super Admin: no duplicate KPI; protected user management visible; announcements and recent activities remain functional.
2. Sales: sales/customer shortcuts and owned personal leads/opportunities; no Finance or User/Role management.
3. Technician: own tickets/installations/maintenance, no Sales/Finance management.
4. Combined-role test user: authorized union with no duplicate cards.
5. New custom role with page view but without module access: restricted; add module grant and verify the shortcut appears.
6. Revoke page permission and reload: shortcut disappears, and direct page access remains denied by middleware.
7. Enable row-scope pilot in an isolated environment to verify missing scope never broadens personal rows.
8. Responsive 1440/1024/375px: carousel and sidebar unchanged.

Do not change the running Railway service branch before code review and manual QA.

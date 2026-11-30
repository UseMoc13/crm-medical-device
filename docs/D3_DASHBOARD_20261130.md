# D3 — Priority Shortcuts & Work Context

Date: 2026-11-30
Base: feature/d2-adaptive-dashboard-kpi-priority
Branch: feature/d3-dashboard-priority-shortcuts-work-context
Status: GitHub source committed; Windows runtime QA and manual acceptance pending.
Do not deploy this branch to the supervisor's Railway environment yet.

## Why
D2 owner QA confirmed:
- 5 + 5 unit tests PASS (29 assertions total)
- Blade compiled, the dashboard rendered and navigated locally
- Super Admin KPI cards show meaningful in-scope business metrics
- My Work is empty for Super Admin when no records are directly assigned
- Quick Actions still used a static sales-first ordering

## Changes
1. Quick Actions are reordered using linked My Work module routes, then visible top KPI module routes. This is ONLY a hint: CrmDashboardWidgetCatalog first checks every candidate using CrmRouteAuthorizationPolicy and CrmPermissionResolver. Unpermitted route names are discarded, never created by ordering.
2. A pure prioritizeLinks() helper preserves original order as fallback, excludes unapproved priority hints, de-duplicates routes, and enforces a six-shortcut limit.
3. My Work adds date context to each owned/assigned record. Installations may show installation_date; opportunities may show expected_close_date; service tickets show their ticket priority if available.
4. Past activities are not treated as upcoming personal tasks. Only activity_date on or after today is used for personal activity counts and previews (record history remains accessible on its normal authorized page).
5. The empty personal work panel explains it is account-assignment-specific; it does NOT imply global records are missing.
6. Responsive work-context styles and more informative shortcut header. Existing KPI, announcement carousel, activity feed, sidebar and permission query remain unchanged.

## Security/compatibility
- NO role_name string comparisons and NO new grants. Multi-role and custom-role rights are resolved by the existing CrmPermissionResolver.
- My Work is always restricted by audited user_id; opt-in data-scope pilots further narrow it.
- Related customer names are not joined into My Work: page-level task view alone must not automatically reveal unrelated customer detail.
- No database migrations, seeders, writes, password changes, or production Railway changes.

## Windows PowerShell — ORIGINAL development worktree
Do not delete the untracked tools/ directory.
Stop the development server first (Ctrl+C) if it is running.

    cd "C:\Users\William\Desktop\crm-medical-device"
    git status --short --branch
    git fetch origin
    git switch --track origin/feature/d3-dashboard-priority-shortcuts-work-context
    php -l .\app\Services\CrmDashboardWidgetCatalog.php
    php -l .\app\Services\CrmDashboardViewData.php
    php -l .\app\Services\CrmDashboardWorkQuery.php
    php -l .\tests\Unit\CrmDashboardQuickLinkPriorityTest.php
    php artisan test --filter=CrmDashboardQuickLinkPriorityTest
    php artisan test --filter=CrmDashboardCardSelectorTest
    php artisan test --filter=CrmDashboardWidgetCatalogTest
    php artisan view:cache
    php artisan view:clear

To test in the local app, run php artisan serve after verifying the local DB target; DO NOT point this run at Railway production.

## Manual acceptance criteria
- Super Admin: priority Quick Actions should begin with authorized operational modules matching active KPIs, e.g. Invoices, Inventory, Deliveries, Service Tickets. No unrelated privileged links are invented by sorting.
- Technician: when assigned a real ticket, a linked item appears with title, ticket status, service priority and opened date; clicking opens that ticket if view permission allows.
- Sales: owned lead and opportunity items display date context; opportunity uses expected_close_date where set.
- Scheduled activities: future events show, past activity-only rows do not appear in My Work.
- Finance-only and custom role: only authorized shortcuts, ordered by visible KPI; no Sales shortcut unless separately granted.
- Multi-role: combining role grants does not create duplicated shortcuts; removing a grant removes the shortcut.
- Narrow screen: task dates/status pills wrap without overlay; announcements and recent activities still readable.

## Follow-up
D3 is source-complete, not yet runtime-tested. D4 can introduce audited operational alerts and deeper work items only after D3 QA passes.

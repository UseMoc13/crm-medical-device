# D4 — Operational Action Center and Permission-Safe Finance Visualization

Date: 2026-11-30
Base branch: feature/d3-dashboard-priority-shortcuts-work-context
Feature branch: feature/d4-dashboard-attention-center
Status: Source implementation committed to GitHub; Windows PHP tests and visual UAT remain pending.
Production Railway branch and data remain UNCHANGED.

## Owner D3 QA evidence
- 14 unit tests PASS, 36 assertions (4 quick-link + 5 selector + 5 widget tests).
- All reviewed dashboard PHP files passed PHP syntax checks, Blade view:cache/view:clear PASS.
- D3 screenshot: Super Admin displays Overdue Rp 2,000,000; Low Stock 4; Deliveries in Transit 1; Service Tickets 14.
- Quick Actions started Invoices, Inventory, Deliveries, Service Tickets; Activities and Create Activity route navigation worked.
- Personal My Work legitimately empty for Super Admin without individual assignments.
- Custom Role and Multi-Role live browser UAT still PENDING; pure permission unit tests have passed.

## D4 changes
1. New CrmDashboardAlerts service: derives only three well-defined action signals from authorized CrmScopedKpiQuery output (invoices.overdue, inventory.below_minimum, warranties.expiring_30_days). Values must be positive and valid, with metric status visible AND target route independently authorized.
2. Dashboard ViewData exposes dashboardAlerts; priority Quick Actions now follows alerts, assigned tasks, and top KPI routes, each independently reauthorized.
3. Action Center groups Priority Alerts and My Work. For unassigned admins it shows meaningful accessible operational alerts without a large personal-work empty state. If no authorized alerts or personal assignments, shows neutral explanatory empty state.
4. New CrmDashboardFinanceVisual uses four existing same-scope financial aggregates (Invoiced, Paid, Outstanding, Overdue). Draws a paid/outstanding stacked bar and separately shows overdue share of outstanding. Overdue is a SUBSET of outstanding, never a third additive segment. Formatting preserves original decimal strings; percentages only are approximate visualization floats.
5. The finance visualization is fully hidden if any of the four metrics is restricted, missing, invalid, or inconsistent. This avoids disguising a restricted amount as zero.
6. No new SQL query, database migration, seeder, scheduled job, role grant or write action.

## Important scope semantics
- An empty Action Center does NOT imply company-wide absence of alerts; it can mean restricted scope.
- Inventory alert counts inventory product/warehouse balance rows, not individual physical devices.
- Invoice values are calculated from the existing KPI's invoice-date period (currently year-to-date); Overdue refers to Sent invoices past their due date within that period, NOT every historical unpaid invoice.
- The alert service never fetches raw customer, invoice, device or patient records.
- Multiple roles and arbitrary custom role names are supported through existing effective permission and data-scope resolvers.
- A detail page's own controller/middleware must still enforce data access; the dashboard is not an authorization bypass.

## Windows verification — original development directory
Stop php artisan serve with Ctrl+C, then run in a new PowerShell terminal WITHOUT PostgresReview DB overrides:

    cd "C:\Users\William\Desktop\crm-medical-device"
    git status --short --branch
    git fetch origin
    git switch --track origin/feature/d4-dashboard-attention-center

    php -l .\app\Services\CrmDashboardAlerts.php
    php -l .\app\Services\CrmDashboardFinanceVisual.php
    php -l .\app\Services\CrmDashboardViewData.php
    php -l .\tests\Unit\CrmDashboardAlertsTest.php
    php -l .\tests\Unit\CrmDashboardFinanceVisualTest.php

    php artisan test --filter=CrmDashboardAlertsTest
    php artisan test --filter=CrmDashboardFinanceVisualTest
    php artisan test --filter=CrmDashboardQuickLinkPriorityTest
    php artisan test --filter=CrmDashboardCardSelectorTest
    php artisan test --filter=CrmDashboardWidgetCatalogTest

    php artisan view:cache
    php artisan view:clear

    php artisan serve

Do not migrate, seed or update the Railway schema for D4.

## Manual local acceptance
1. Super Admin: Action Center should show two priority alerts matching current screenshot's positive data (Overdue invoice 2m IDR; Inventory below minimum 4); warranty alert only if positive.
2. The alert links should open Invoices or Inventory. No dead/placeholder link.
3. "My Work" should appear in Action Center for Sales/Technician only when the account has its own permitted assignments. Absence of records should not trigger a global count query.
4. Authorized finance viewer: stacked financial bar shows Paid vs Outstanding, and overdue share under the bar; amounts match the KPI/report view for the same period.
5. Technician or non-finance custom role: finance chart and invoice alert hidden unless full source permission/data_scope and valid aggregates are present.
6. With a permission removed, alert disappears on refresh; direct URL remains blocked by existing middleware.
7. Multi-Role: no duplicates or broadened data_scope; only effective explicitly granted scope values permitted.
8. Test 1440, 1024 and 375px widths; alerts, amounts, action links, announcements, sidebar and recent activities should remain readable.
9. Test that other pages and Railway production are not modified.

Next: D5 regression/UAT across real role combinations and final review before a controlled release merge. Full responsive and live database UAT have NOT been performed by the assistant.

# D7 — Fluid Dashboard Layout, Green Controls, Additional Widgets

Date: 2026-11-30
Base: feature/d6-dashboard-personal-widgets-charts
Branch: feature/d7-dashboard-fluid-layout-green-widgets
Status: Source committed; static markup/JS inspection PASS; local Windows PHP tests and browser acceptance PENDING.
Production Railway is unchanged. No DB/schema/permission writes.

## Owner-reported issue and goal
- Three cards in dash-kpi-grid left visible whitespace instead of naturally filling their container.
- D6 fixed two-column stacks left the right half sparsely populated for a restricted custom role ("William Only").
- Owner requests dashboard button green variable --green: #15966f, flexible positioning/resizing of every section, and additional sections.
- Preserve one dashboard shared by custom/multiple roles, effective permissions, and scoped data.

## D7 additions
1. Responsive KPI Grid
   - CSS uses grid-template-columns: repeat(auto-fit,minmax(min(100%,230px),1fr));
   - Three KPI cards grow naturally to fill a full-width parent rather than reserving a fourth missing card.
   - Narrow widths use smaller minimums and eventually one column; cards can wrap long currency values safely.
2. Green dashboard action theme
   - --green: #15966f applied to dashboard controls (Customize/Apply/Show all/Hide all/Reset and selected finance mode), links, hover/focus, and green count-chart bars.
   - Nav/sidebar and global site theme are not changed.
3. Flexible section placement
   - A progressive-enhancement dashboard layout replaces fixed left/right stacks in the browser while preserving the same server-rendered widget DOM and fallback if JS is disabled.
   - Choice per authorized widget: Auto (balance shortest column), Left, Right, Full width.
   - Move Up/Down within the customizer; Reset restores order and recommended positions, Show all and Hide all preserved.
   - KPI Cards default to Full width. Other sections default to Auto. On <=970px screens, original user order becomes a single column.
   - User preferences persist under the existing browser-local account-hashed key; old D6 visibility, chart mode, and chart group selections remain compatible.
   - No DB record names/values in browser localStorage, only widget identifiers, positioning and chart selection.
4. Three additional widgets:
   - Module Directory: list of all authorized (managed-route) CRM shortcuts.
   - KPI Library: personal and explicitly scope-visible aggregate KPIs; restricted metrics are never included.
   - My Workload Overview: existing owner/assignee-scoped counts for accessible work subjects. Only defaults visible when at least one matching task exists.
   - Each is opt-in except My Workload when nonzero; these do NOT add new SQL queries for business records.
   - The server decides availability; client preference never expands data scope, bypasses route permissions, or invents content.
5. D7 SQL-backed integration assertions:
   - View-only custom Lead role can access permitted Module Directory, KPI Library and Workload values.
   - Invoices and User Management remain absent.
   - Announcements-only custom role receives no fake sales/finance KPI sections.

## Files
- app/Services/CrmDashboardViewData.php
- resources/views/dashboard/index.blade.php
- tests/Feature/CrmDashboardRoleScopeIntegrationTest.php
- docs/D7_FLUID_DASHBOARD_20261130.md

## Static checks completed
- JS customization and announcement carousel script both parsed using JS syntax parser, without evaluating Blade expressions.
- HTML tag counts balanced (div, section, form).
- Blade @if/@endif, @foreach/@endforeach, @unless/@endunless balanced.
- Cross-role integration assertions added but NOT EXECUTED on owner Windows yet.

## PowerShell — ORIGINAL DEVELOPMENT FOLDER

Stop php artisan serve with Ctrl+C and run:

    cd "C:\Users\William\Desktop\crm-medical-device"
    git status --short --branch
    git fetch origin
    git switch --track origin/feature/d7-dashboard-fluid-layout-green-widgets

    php -l .\app\Services\CrmDashboardViewData.php
    php -l .\tests\Feature\CrmDashboardRoleScopeIntegrationTest.php
    php artisan test --filter=CrmDashboard
    php artisan view:cache
    php artisan view:clear
    php artisan serve

If the branch is already checked out, use git switch feature/d7-dashboard-fluid-layout-green-widgets instead of --track.
DO NOT run migrations or seeders.

## D7 Manual QA
1. Custom Role with 3 KPIs: three cards expand to fill full width; resize 1440/1024/768/375px, no horizontal overflow.
2. Customize shows three new widgets if their existing permissions/data scopes allow; Finance widgets absent without Finance access.
3. Switch KPI Cards: Full width -> Left -> Right -> Auto. Confirm layout reflows and no KPI cards disappear.
4. Move panel Up/Down, choose Left/Right/Full, refresh, confirm saved preferences persist for that account/browser.
5. "Auto" balances panel columns after an uneven section. Hide announcement panel and verify remaining panels fill usable space; no fixed empty right column.
6. Mobile (<970px): all visible widgets form one stacked column in saved order; reset and Show all/Hide all work.
7. Announcements autoplay/navigation and customizer remain working after DOM rearrangement; live links and buttons are still clickable.
8. Test Super Admin, Sales, Technician, Warehouse, Finance, one Multi-Role and one Custom Role login, checking no data leakage and direct-URL restrictions.
9. Verify visual #15966f on Customize, filter Apply, selected finance controls, customizer action buttons.
10. Cross-login in same browser: preferences never mix between user IDs.
11. Test with JavaScript disabled: the original server-rendered dashboard still shows in its D6 layout as a readable fallback.
12. Beware already-saved D6 preferences: "Reset" applies new default placement and visibility; this intentionally does not erase financial chart mode or period filter.
13. Firefox/Chrome focus, responsive sidebar, keyboard navigation, carousel, and browser back behavior.

## Release conditions
Automated PHP/Blade and owner visual acceptance of D7, plus live-role UAT and backend authorization validation are required before merging to the Railway release branch. Prior D5 35/35 tests were PASS; D6 and D7 change implementation and are not assumed to pass without rerun.

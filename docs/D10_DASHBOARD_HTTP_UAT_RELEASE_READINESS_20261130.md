# D10 — Dashboard HTTP Authorization & Release Readiness

Date: 2026-11-30
Base: feature/d9-dashboard-smart-defaults-ux
Branch: feature/d10-dashboard-http-authorization-release-qa
State: D10 full Windows automated regression PASS, 76/76 tests and 373 assertions (2026-11-30). Real cross-role browser UAT remains PENDING. Owner requested direct source merge into release/crm-railway-review.
Railway production, original Postgres and PostgresReview are UNCHANGED.

## D10 owner QA checkpoint — 2026-11-30 23:11 WIB

Evidence supplied by owner in original development worktree C:\Users\William\Desktop\crm-medical-device:

- Checked out `feature/d10-dashboard-http-authorization-release-qa` successfully.
- `php -l` for both new feature test files: PASS.
- `php artisan test --filter=CrmDashboardHttpAuthorizationTest`: **9 tests PASS / 37 assertions**.
- `php artisan test --filter=CrmDashboardRouteContractTest`: **4 tests PASS / 60 assertions**.
- `php artisan test --filter=CrmDashboard`: **74 tests PASS / 370 assertions**, including D1–D9 and both new D10 classes.
- `php artisan view:cache` and `php artisan view:clear`: PASS.
- `php artisan serve`: localhost server started, dashboard HTML and assets requested, no exception visible in submitted logs.

Acceptance interpretation: **G1 PASS (automated dashboard and HTTP tests)**. G2 real-role live browser acceptance, G3 complete live authorization/logout/role-change checks, G4 supervisor approval and G5 controlled merge/rollback remain **PENDING**. A mock-based successful HTTP controller test does not substitute for the real-controller browser UAT.

## Full Laravel suite checkpoint — 2026-11-30 (owner Windows)

Owner ran `php artisan test` (not only `--filter=CrmDashboard`). Result:

- **75 tests PASS / 1 FAIL, 372 assertions**.
- The ONLY failure was Laravel's stock `tests/Feature/ExampleTest.php` expecting `GET /` to return **200** when the CRM intentionally redirects unauthenticated guests to `login` with **302**.
- This is an outdated test expectation, not evidence of an application authorization defect. The D10 HTTP guard suite already verified guest redirect behavior.
- Fixed `tests/Feature/ExampleTest.php` on this branch to assert `assertRedirect(route('login'))`. Middleware, routes, authentication and production behavior remain unchanged.
- **Post-fix full-suite re-run is PENDING**. Do not claim 76/76 until the owner executes the commands below and provides the results.

Run in the original development worktree after fetching this fix:

    cd "C:\\Users\\William\\Desktop\\crm-medical-device"
    git pull --ff-only origin feature/d10-dashboard-http-authorization-release-qa
    php -l .\\tests\\Feature\\ExampleTest.php
    php artisan test --filter=ExampleTest
    php artisan test

If the entire suite passes, this closes the automated full-suite gate but NOT cross-role browser UAT, data-scope/manual route checks, or supervisor-approved deployment.

## Full suite PASS and owner-requested source merge checkpoint — 2026-11-30

After repairing the stale Laravel default guest/200 expectation in `tests/Feature/ExampleTest.php`, owner executed in the original development worktree:

- `php -l tests/Feature/ExampleTest.php`: **PASS**.
- `php artisan test --filter=ExampleTest`: **2 tests PASS, 3 assertions**.
- `php artisan test`: **76 tests PASS, 373 assertions**, duration **1.42s**; no test failures.
- No schema migration or seeder was required.

Pre-merge GitHub comparison `release/crm-railway-review...feature/d10-dashboard-http-authorization-release-qa`: release is ancestor, **97 commits ahead, 0 behind, 34 changed files** before adding this checkpoint. No migrations, seeders, route definitions, or authorization middleware were changed by the dashboard feature range.

Owner specifically requested merging the completed D1–D10 dashboard source to `release/crm-railway-review`, while earlier release gates identified **actual cross-role browser UAT and Railway runtime smoke tests** as still pending. A source merge is not equivalent to those acceptances. If Railway monitors the release branch, a successful push may trigger a deployment; verify its deployment status and do not run migrations/seeders unnecessarily.

## D9 owner acceptance evidence

- **61 dashboard tests PASS, 273 assertions** (2026-11-30 23:03 WIB).
- PHP lint PASS for LayoutAdvisor, DashboardViewData and LayoutAdvisorTest.
- Blade view:cache and view:clear PASS.
- Local server served dashboard and announcement detail without visible exception in supplied log.
- Owner explicitly said "sudah aman". This confirms automated QA and local navigation, NOT full real-user UAT.

## D10 scope

Security/release validation, not more widgets. Dashboard D1–D9 now has permission- and scope-aware KPI, alerts, multi-role/custom-role personal work, optional charts, client-side layout preferences, and smart defaults. Release gating now requires HTTP-level authorization and real role acceptance.

## New regression tests

### tests/Feature/CrmDashboardHttpAuthorizationTest.php

- Exercises the real Laravel web middleware chain and actual named business URLs.
- Guests: dashboard redirect to login, JSON 401.
- Inactive sessions blocked before reaching business routes.
- Custom view-only role: Lead Create, POST Lead, Invoice, Users, Roles URLs denied.
- Authorized Lead index request allowed through web session and SQL-backed grants; only its business handler is replaced by a side-effect-free test response.
- No-store/private cache and nosniff headers on permitted HTML responses.
- Multi-role permission union: module grant in one role and page view grant in another allow Leads but not Billing/Admin.
- Role permission revocation blocks direct GET on the next request.
- Non-system forged Super Admin label cannot browse protected admin pages.
- System Super Admin can pass administration HTTP guard.
- Module base grant alone cannot access the page without the page grant.

### tests/Feature/CrmDashboardRouteContractTest.php

- Checks dashboard/login/logout route names and HTTP verbs.
- Checks important dashboard links remain registered and classified as managed.
- Checks the backend Delivery, Installation, Service Ticket and Maintenance status routes remain PATCH with managed permissions. UI forms and JavaScript must still be verified separately to submit PATCH rather than POST.

### Test isolation

The HTTP suite refuses schema creation on any DB except **SQLite :memory:**. All test accounts are fake and passwords unused. Route tests do not touch DB. The authorized request's controller is mocked so no unrelated business queries run. THIS DOES NOT replace testing real controller pages in browser UAT.

No migration, seeder, real database write, credentials change, or Railway deployment is part of D10.

## PowerShell — original development worktree

Stop the dev server (Ctrl+C). Open a fresh PowerShell terminal (NOT the Railway seed/tunnel terminal).

    cd "C:\Users\William\Desktop\crm-medical-device"
    git status --short --branch
    git fetch origin
    git switch --track origin/feature/d10-dashboard-http-authorization-release-qa

    php -m | findstr /i "pdo_sqlite sqlite3"
    php -l .\tests\Feature\CrmDashboardHttpAuthorizationTest.php
    php -l .\tests\Feature\CrmDashboardRouteContractTest.php

    php artisan test --filter=CrmDashboardHttpAuthorizationTest
    php artisan test --filter=CrmDashboardRouteContractTest
    php artisan test --filter=CrmDashboard

    php artisan view:cache
    php artisan view:clear
    php artisan serve

No migrations/seeding. Do not bypass the SQLite test safety guard if a test fails. Save exact test failure and stack trace. Previously untracked tools/ directory should be left untouched.

## D11 preliminary merge-readiness review (read-only, 2026-11-30)

GitHub compare `release/crm-railway-review...feature/d10-dashboard-http-authorization-release-qa` shows:

- `status: ahead`, feature **94 commits ahead**, **0 behind** release.
- **33 files** in the compare output: dashboard read-model services and Blade view; tests; D1–D10 markdown documentation.
- No migration, seeder, `routes/web.php`, controller, bootstrap or authorization middleware changes appear in that compare.
- This makes a **fast-forward merge possible by ancestry at inspection time**, but does not prove that all live workflows, responsive browser layouts, or Railway build/deployment are accepted.
- `Big-Changes` is **diverged** from this feature and must NOT be merged as part of the dashboard release.

**Do not fast-forward production yet.** Actual live login/browser authorization UAT, scoped metric parity, and supervisor/owner release approval are still missing. Re-run `git fetch`, `git status` and `git merge-base --is-ancestor` immediately before any later merge, because refs may change.

Suggested read-only PowerShell gate in original development folder:

    cd "C:\Users\William\Desktop\crm-medical-device"
    git fetch origin
    git status --short --branch
    git diff --stat origin/release/crm-railway-review...origin/feature/d10-dashboard-http-authorization-release-qa
    git merge-base --is-ancestor origin/release/crm-railway-review origin/feature/d10-dashboard-http-authorization-release-qa
    if ($LASTEXITCODE -eq 0) { "Release is an ancestor of D10: YES" } else { "Release is an ancestor of D10: NO" }

This preflight is read-only and does not touch Railway or either database.

## Manual browser UAT matrix — local or disposable staging only

| Viewer | Expected content | Direct-URL checks |
| --- | --- | --- |
| Super Admin | Alerts, finance, sales/ops charts when visible | User/Role admin accessible |
| Sales | Owned leads/opportunities, activities, sales shortcuts | /users, /roles, /invoices denied without extra grants |
| Technician | Assigned service tickets, installation/maintenance | /leads and /invoices denied without extra grants |
| Warehouse | Authorized inventory, low stock, stock links | /invoices denied without grant |
| Delivery | In-transit deliveries and authorized links | /users denied |
| Finance | Scoped invoices, paid/outstanding and gauge | /leads denied without grant |
| View-only custom role | Authorized list view but cannot create/update/delete | /leads/create and POST /leads denied |
| Multi-role Sales+Technician | Union of grants; own/assigned data without duplicate links | Billing/Admin denied without explicit grants |
| Inactive / Guest | No private CRM data | Login redirect or JSON 401 |

Note: role labels alone do NOT determine effective rights; compare all actual grants and scopes.

Additional manual checks:
- Open each status workflow form in the browser and actually submit its status action. Confirm the method spoofing/request is PATCH and no MethodNotAllowedHttpException is raised.
- Use Recommended, Show All, Hide All, position Auto/Left/Right/Full, Move Up/Down, refresh. Cross-login browser preferences stay per account.
- Try 1440px/1024px/375px viewports and keyboard focus.
- Invoice period changes only invoice-date KPI values; current snapshot metrics stay unchanged.
- Authorized links must open actual controller list/detail pages. HTTP auth tests mock the successful handler, not the middleware.
- Verify logout and back-button caching, no customer/data leak to another account.
- Compare dashboard numbers to authorized source module lists for same scope/period.
- Avoid weak/reused credentials, public screenshots of customer information, or writes to Railway databases for testing.

## Release gates — ALL required

G1. New HTTP tests and full CrmDashboard regression PASS.
G2. Real browser UAT across Super Admin, Sales, Technician, Finance, Warehouse, Delivery, Multi-role and Custom Role PASS.
G3. Direct-URL denials, inactive session, permission revocation, browser storage isolation PASS.
G4. Supervisor approval of reviewed scope and production deployment time.
G5. Review feature-vs-release changes and rollback plan; controlled merge, never automatic.

Do not merge into release/crm-railway-review or Big-Changes or deploy the live Railway app before those gates. Original Postgres stays untouched and PostgresReview must not be reseeded.

After gates pass: D11 controlled release candidate integration/review. A GitHub source branch is not itself proof of production readiness.

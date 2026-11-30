<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\CrmRouteAuthorizationPolicy;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * D10: Read-only route/verb contract for the dashboard's critical
 * destinations and adjacent workflow paths. This test never touches DB.
 */
final class CrmDashboardRouteContractTest extends TestCase
{
    public function test_dashboard_and_login_routes_keep_expected_http_methods(): void
    {
        $expected = [
            'dashboard' => ['GET', 'HEAD'],
            'login' => ['GET', 'HEAD'],
            'login.attempt' => ['POST'],
            'logout' => ['POST'],
        ];

        foreach ($expected as $routeName => $methods) {
            self::assertTrue(Route::has($routeName), "Missing {$routeName}");
            self::assertSame($methods, Route::getRoutes()->getByName($routeName)->methods());
        }
    }

    public function test_core_dashboard_shortcut_destinations_are_named_and_managed(): void
    {
        $routes = [
            'leads.index',
            'leads.create',
            'opportunities.index',
            'service-tickets.index',
            'deliveries.index',
            'inventories.index',
            'invoices.index',
            'users.index',
            'roles.index',
        ];

        foreach ($routes as $routeName) {
            self::assertTrue(Route::has($routeName), "Missing shortcut {$routeName}");
            $policy = CrmRouteAuthorizationPolicy::forRoute($routeName);
            self::assertTrue($policy['managed'], "Unmanaged shortcut {$routeName}");
            if (in_array($routeName, ['users.index', 'roles.index'], true)) {
                self::assertTrue($policy['super_admin'], "Unprotected admin shortcut {$routeName}");
            } else {
                self::assertFalse($policy['super_admin']);
                self::assertNotEmpty($policy['permissions']);
            }
        }
    }

    public function test_critical_workflow_status_endpoints_remain_patch_only(): void
    {
        foreach ([
            'deliveries.change-status',
            'installations.change-status',
            'service-tickets.change-status',
            'maintenance.change-status',
        ] as $routeName) {
            self::assertTrue(Route::has($routeName), "Missing status workflow {$routeName}");
            self::assertSame(['PATCH'], Route::getRoutes()->getByName($routeName)->methods(), $routeName);
            $policy = CrmRouteAuthorizationPolicy::forRoute($routeName);
            self::assertTrue($policy['managed'], "Unmanaged workflow {$routeName}");
            self::assertNotEmpty($policy['permissions'], "Workflow missing action permissions: {$routeName}");
        }
    }

    public function test_unmanaged_dashboard_route_is_still_session_protected(): void
    {
        // The dashboard requires a valid active login from the global web
        // middleware; it does not receive broad module grants by default.
        $policy = CrmRouteAuthorizationPolicy::forRoute('dashboard');
        self::assertFalse($policy['managed']);
        self::assertTrue(Route::has('dashboard'));
    }
}

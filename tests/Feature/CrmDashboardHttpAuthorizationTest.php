<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\LeadController;
use App\Http\Controllers\UserController;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use RuntimeException;
use Tests\TestCase;

/**
 * D10: HTTP-edge authorization regression.
 *
 * Business handlers are mocked for permitted requests so the test exercises
 * real web middleware, matched route name, auth session, and SQL-backed RBAC
 * without executing unrelated CRM controller queries or mutating live data.
 *
 * This suite must NEVER create tables on PostgreSQL/Railway. It refuses all
 * DB connections except an isolated SQLite :memory: test database.
 */
final class CrmDashboardHttpAuthorizationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (DB::connection()->getDriverName() !== 'sqlite'
            || DB::connection()->getDatabaseName() !== ':memory:') {
            throw new RuntimeException('D10 HTTP QA requires SQLite :memory:. Refusing database writes.');
        }

        Schema::create('users', function (Blueprint $table) {
            $table->string('user_id')->primary();
            $table->string('name');
            $table->string('email');
            $table->string('password');
            $table->string('status');
            $table->string('branch_id')->nullable();
        });
        Schema::create('roles', function (Blueprint $table) {
            $table->string('role_id')->primary();
            $table->string('role_name');
            $table->boolean('is_system')->default(false);
        });
        Schema::create('user_roles', function (Blueprint $table) {
            $table->string('user_id');
            $table->string('role_id');
        });
        Schema::create('permissions', function (Blueprint $table) {
            $table->string('permission_id')->primary();
            $table->string('permission_name')->unique();
        });
        Schema::create('role_permissions', function (Blueprint $table) {
            $table->string('role_id');
            $table->string('permission_id');
            $table->string('data_scope')->nullable();
        });

        DB::table('users')->insert([
            ['user_id' => 'u1', 'name' => 'QA Owner', 'email' => 'qa.owner@example.test', 'password' => 'unused', 'status' => 'active'],
            ['user_id' => 'u2', 'name' => 'QA Other', 'email' => 'qa.other@example.test', 'password' => 'unused', 'status' => 'active'],
            ['user_id' => 'u3', 'name' => 'QA Disabled', 'email' => 'qa.disabled@example.test', 'password' => 'unused', 'status' => 'inactive'],
        ]);
    }

    private function grant(string $role, string $name, ?string $scope = null): void
    {
        $id = DB::table('permissions')->where('permission_name', $name)->value('permission_id');
        if ($id === null) {
            $id = 'p' . (DB::table('permissions')->count() + 1);
            DB::table('permissions')->insert(['permission_id' => $id, 'permission_name' => $name]);
        }
        DB::table('role_permissions')->insert([
            'role_id' => $role, 'permission_id' => $id, 'data_scope' => $scope,
        ]);
    }

    private function assign(string $name, string $role, bool $system = false, string $user = 'u1'): void
    {
        DB::table('roles')->insert([
            'role_id' => $role, 'role_name' => $name, 'is_system' => $system,
        ]);
        DB::table('user_roles')->insert(['user_id' => $user, 'role_id' => $role]);
    }

    private function actAs(string $id = 'u1'): void
    {
        $this->actingAs(User::query()->findOrFail($id), 'web');
    }

    public function test_guests_are_redirected_before_dashboard_and_denied_json_access(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->getJson('/')->assertStatus(401)->assertJsonPath('message', 'Unauthenticated.');
        $this->getJson('/invoices')->assertStatus(401)->assertJsonPath('message', 'Unauthenticated.');
    }

    public function test_inactive_account_cannot_open_dashboard_or_managed_pages(): void
    {
        $this->actAs('u3');
        $this->get('/')->assertRedirect(route('login'));

        $this->actAs('u3');
        $this->getJson('/invoices')->assertStatus(401);
    }

    public function test_view_only_custom_role_cannot_open_create_delete_finance_or_admin_urls(): void
    {
        $this->assign('Custom Lead Reviewer', 'r1');
        $this->grant('r1', 'customer_lead.access');
        $this->grant('r1', 'crm_page.leads.view', 'own');
        $this->actAs();

        $this->get('/leads/create')->assertForbidden();
        $this->post('/leads', ['company_name' => 'Should Not Be Stored'])->assertForbidden();
        $this->get('/invoices')->assertForbidden();
        $this->get('/users')->assertForbidden();
        $this->get('/roles')->assertForbidden();
    }

    public function test_legal_lead_listing_passes_http_guard_and_gets_no_store_headers(): void
    {
        $this->assign('Custom Lead Reviewer', 'r1');
        $this->grant('r1', 'customer_lead.access');
        $this->grant('r1', 'crm_page.leads.view', 'own');
        $this->actAs();

        // The route, middleware and authorization stay real; only the
        // business handler is replaced with a side-effect-free response.
        $handler = Mockery::mock(LeadController::class);
        $handler->shouldReceive('index')->once()->andReturn(response('D10 AUTHORIZED LEADS'));
        $this->app->instance(LeadController::class, $handler);

        $response = $this->get('/leads');
        $response->assertOk()->assertSeeText('D10 AUTHORIZED LEADS');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $cacheHeader = $response->baseResponse->headers->get('Cache-Control', '');
        self::assertStringContainsString('private', $cacheHeader);
        self::assertStringContainsString('no-store', $cacheHeader);
    }

    public function test_multi_role_union_allows_grants_split_across_roles_but_not_billing(): void
    {
        $this->assign('Module-only Role', 'base');
        $this->assign('Page-only Role', 'page');
        $this->grant('base', 'customer_lead.access');
        $this->grant('page', 'crm_page.leads.view', 'own');
        $this->actAs();

        $handler = Mockery::mock(LeadController::class);
        $handler->shouldReceive('index')->once()->andReturn(response('D10 MULTI ROLE'));
        $this->app->instance(LeadController::class, $handler);

        $this->get('/leads')->assertOk()->assertSeeText('D10 MULTI ROLE');
        $this->get('/invoices')->assertForbidden();
        $this->get('/users')->assertForbidden();
    }

    public function test_permission_revocation_takes_effect_at_http_edge_on_next_request(): void
    {
        $this->assign('Sales Reviewer', 'sales');
        $this->grant('sales', 'customer_lead.access');
        $this->grant('sales', 'crm_page.leads.view', 'own');
        $this->actAs();

        $handler = Mockery::mock(LeadController::class);
        $handler->shouldReceive('index')->once()->andReturn(response('AUTHORIZED BEFORE REVOCATION'));
        $this->app->instance(LeadController::class, $handler);

        $this->get('/leads')->assertOk();
        $id = DB::table('permissions')->where('permission_name', 'crm_page.leads.view')->value('permission_id');
        DB::table('role_permissions')->where('role_id', 'sales')->where('permission_id', $id)->delete();

        $this->get('/leads')->assertForbidden();
        $this->get('/leads/create')->assertForbidden();
    }

    public function test_forged_non_system_super_admin_cannot_browse_administration(): void
    {
        $this->assign('Super Admin', 'fake', false);
        $this->actAs();

        $this->get('/users')->assertForbidden();
        $this->get('/roles')->assertForbidden();
    }

    public function test_protected_system_super_admin_may_pass_http_administration_policy(): void
    {
        $this->assign('Super Admin', 'real', true);
        $this->actAs();

        $handler = Mockery::mock(UserController::class);
        $handler->shouldReceive('index')->once()->andReturn(response('D10 ADMIN AUTHORIZED'));
        $this->app->instance(UserController::class, $handler);

        $this->get('/users')->assertOk()->assertSeeText('D10 ADMIN AUTHORIZED');
    }

    public function test_incomplete_module_permission_cannot_authorize_page_access(): void
    {
        $this->assign('Incomplete CRM Grant', 'base');
        $this->grant('base', 'customer_lead.access');
        $this->actAs();

        $this->get('/leads')->assertForbidden();
        $this->get('/leads/create')->assertForbidden();
    }
}

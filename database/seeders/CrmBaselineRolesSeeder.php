<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Services\CrmRoleAccessCatalog;
use App\Services\CrmRoleTemplateCatalog;
use App\Services\CrmWorkflowAccess;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Optional, explicitly invoked baseline for an EMPTY REVIEW installation.
 * Creates only ordinary roles and additive grants, never a user or Super Admin.
 * All new data_scope values are NULL (never 'all').
 * Stakeholders must approve any assignment of real users to these roles.
 */
final class CrmBaselineRolesSeeder extends Seeder
{
    /**
     * Modules mirror the legacy A6.1 migration's baseline mappings.
     * Do not expand module entry automatically based on UI template pages.
     */
    private const BASE_ROLES = [
        'Admin' => ['announcements.manage'],
        'Delivery Staff' => ['catalog.access', 'delivery.access', 'installation.access'],
        'Finance' => ['billing.access', 'reporting.access'],
        'Management' => ['reporting.access'],
        'Sales' => ['customer_lead.access', 'sales_crm.access', 'catalog.access'],
        'Technician' => ['catalog.access', 'installation.access', 'service.access'],
        'Warehouse' => ['catalog.access', 'catalog.manage', 'inventory.access'],
    ];

    public function run(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            throw new RuntimeException('CRM role baseline requires PostgreSQL.');
        }

        DB::transaction(function (): void {
            foreach (self::BASE_ROLES as $roleName => $modules) {
                $roleId = $this->ordinaryRoleId($roleName);
                $template = CrmRoleTemplateCatalog::forRoleName($roleName);
                if ($template === '') {
                    throw new RuntimeException("No approved role template for {$roleName}.");
                }

                foreach ($modules as $name) {
                    $this->grant($roleId, $name);
                }

                $pageActions = CrmRoleTemplateCatalog::pages($template);
                foreach ($pageActions as $page => $actions) {
                    foreach ($actions as $action) {
                        $this->grant($roleId, CrmRoleAccessCatalog::key($page, $action));
                    }
                }

                foreach (CrmRoleTemplateCatalog::workflows($template) as $workflow) {
                    $meta = CrmWorkflowAccess::ACTIONS[$workflow] ?? null;
                    if ($meta === null || !in_array($meta['action'], $pageActions[$meta['page']] ?? [], true)) {
                        throw new RuntimeException("Workflow template is inconsistent: {$workflow}.");
                    }
                    $this->grant($roleId, CrmWorkflowAccess::key($workflow));
                }
            }
        }, 3);
    }

    private function ordinaryRoleId(string $name): string
    {
        $existing = DB::table('roles')
            ->whereRaw('LOWER(role_name) = ?', [strtolower($name)])
            ->first(['role_id', 'is_system']);

        if ($existing !== null) {
            if ((bool) $existing->is_system) {
                throw new RuntimeException("Refusing to modify system role {$name}.");
            }
            return (string) $existing->role_id;
        }

        $id = (string) Str::uuid();
        DB::table('roles')->insert([
            'role_id' => $id,
            'role_name' => $name,
            'description' => 'CRM review baseline role; permissions require approval for real users',
            'is_system' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        return $id;
    }

    private function grant(string $roleId, string $permissionName): void
    {
        $permissionId = DB::table('permissions')
            ->where('permission_name', $permissionName)
            ->value('permission_id');
        if (!$permissionId) {
            throw new RuntimeException("Missing permission catalogue entry: {$permissionName}.");
        }

        DB::table('role_permissions')->insertOrIgnore([
            'role_permission_id' => (string) Str::uuid(),
            'role_id' => $roleId,
            'permission_id' => $permissionId,
            'data_scope' => null,
            'created_at' => now(),
        ]);
    }
}

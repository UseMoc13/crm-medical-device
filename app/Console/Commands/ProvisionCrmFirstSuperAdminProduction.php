<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * One-time, interactive first Super Admin provisioning for an EMPTY production
 * review installation. Never resets an existing account or grants broad scopes.
 *
 * The existing local-only BootstrapCrmSuperAdmin command remains unchanged.
 */
final class ProvisionCrmFirstSuperAdminProduction extends Command
{
    protected $signature = 'crm:super-admin:provision-production
                            {--expect-database= : Exact PostgreSQL database name, required}
                            {--email= : Email address of a NEW Super Admin account}
                            {--dry-run : Run safety checks without writing anything}';

    protected $description = 'Safely provision the FIRST protected CRM Super Admin in an empty production review database.';

    public function handle(): int
    {
        if (! app()->environment('production') || (bool) config('app.debug')) {
            $this->error('Refused: this command requires APP_ENV=production and APP_DEBUG=false.');
            return self::FAILURE;
        }

        if (DB::connection()->getDriverName() !== 'pgsql') {
            $this->error('Refused: PostgreSQL is required.');
            return self::FAILURE;
        }

        $expectedDb = trim((string) $this->option('expect-database'));
        if ($expectedDb === '') {
            $this->error('Refused: pass --expect-database=<exact PostgreSQL database name>.');
            return self::FAILURE;
        }

        try {
            $actualDb = (string) DB::selectOne('select current_database() as name')->name;
            $schema = (string) DB::selectOne('select current_schema() as name')->name;
            if (! hash_equals($expectedDb, $actualDb) || $schema !== 'public') {
                throw new RuntimeException('Database name or schema does not match the explicitly expected target.');
            }

            $this->checkReadiness();
        } catch (Throwable $e) {
            $this->error('Preflight refused: ' . $this->safeFailure($e));
            return self::FAILURE;
        }

        $this->info('Preflight PASS: production safeguards, PostgreSQL target, schema, migrations and empty users table.');
        $this->line('Database: ' . $actualDb . ' | Schema: ' . $schema);

        if ((bool) $this->option('dry-run')) {
            $this->info('DRY RUN completed; no data was changed.');
            return self::SUCCESS;
        }

        if (! $this->input->isInteractive()) {
            $this->error('Refused: first-account provisioning requires an interactive terminal.');
            return self::FAILURE;
        }

        $email = Str::lower(trim((string) ($this->option('email') ?: $this->ask('New Super Admin email'))));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            $this->error('Enter a valid email address (maximum 150 characters).');
            return self::FAILURE;
        }

        $name = trim((string) $this->ask('Display name', 'CRM Super Administrator'));
        if ($name === '' || mb_strlen($name) > 150) {
            $this->error('Display name must be between 1 and 150 characters.');
            return self::FAILURE;
        }

        $password = (string) $this->secret('New password (hidden; minimum 14 characters)');
        $confirmed = (string) $this->secret('Confirm new password (hidden)');
        if (strlen($password) < 14 || strlen($password) > 200 || ! hash_equals($password, $confirmed)) {
            unset($password, $confirmed);
            $this->error('Password must be 14–200 characters and match its confirmation.');
            return self::FAILURE;
        }
        unset($confirmed);

        $confirmation = trim((string) $this->ask('Type PROVISION FIRST SUPER ADMIN to confirm'));
        if (! hash_equals('PROVISION FIRST SUPER ADMIN', $confirmation)) {
            unset($password);
            $this->warn('Confirmation did not match; no changes were made.');
            return self::FAILURE;
        }

        try {
            DB::transaction(function () use ($email, $name, $password, $expectedDb): void {
                // Same advisory lock as the existing local bootstrap: serialize first-admin creation.
                DB::select('SELECT pg_advisory_xact_lock(20261112, 190000)');
                if ((string) DB::selectOne('SELECT current_database() AS name')->name !== $expectedDb) {
                    throw new RuntimeException('Database changed during provisioning.');
                }

                // Repeat the data-sensitive checks INSIDE the lock and transaction.
                $this->checkReadiness();
                if (DB::table('users')->whereRaw('LOWER(email) = ?', [$email])->exists()) {
                    throw new RuntimeException('This email address is already registered.');
                }

                $role = DB::table('roles')
                    ->whereRaw('LOWER(role_name) = ?', ['super admin'])
                    ->get(['role_id', 'is_system']);
                if ($role->count() > 1) {
                    throw new RuntimeException('Ambiguous Super Admin role names.');
                }
                if ($role->isNotEmpty() && ! (bool) $role->first()->is_system) {
                    throw new RuntimeException('Unprotected Super Admin role exists.');
                }

                if ($role->isEmpty()) {
                    $roleId = (string) Str::uuid();
                    DB::table('roles')->insert([
                        'role_id' => $roleId,
                        'role_name' => 'Super Admin',
                        'description' => 'Protected system administrator. Normal workflow validations still apply.',
                        'is_system' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                } else {
                    $roleId = (string) $role->first()->role_id;
                }

                $userId = (string) Str::uuid();
                DB::table('users')->insert([
                    'user_id' => $userId,
                    'role_id' => $roleId, // legacy compatibility
                    'branch_id' => null,
                    'name' => $name,
                    'email' => $email,
                    'password' => Hash::make($password),
                    'status' => 'active',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                DB::table('user_roles')->insert([
                    'user_role_id' => (string) Str::uuid(),
                    'user_id' => $userId,
                    'role_id' => $roleId,
                    'is_primary' => true,
                    'assigned_by' => null,
                    'created_at' => now(),
                ]);
                DB::table('audit_logs')->insert([
                    'audit_log_id' => (string) Str::uuid(),
                    'user_id' => $userId,
                    'action' => 'INSERT',
                    'table_name' => 'user_roles',
                    'record_id' => $userId,
                    'old_value' => null,
                    'new_value' => 'First Super Admin provisioning by production CLI',
                    'created_at' => now(),
                ]);
            }, 3);
        } catch (Throwable $e) {
            // Avoid printing exception SQL/bindings, e.g. password hashes.
            unset($password);
            $this->error('Provisioning aborted; transaction rolled back. No credentials were printed.');
            return self::FAILURE;
        } finally {
            unset($password);
        }

        $this->info('First protected Super Admin provisioned. Verify login and then secure the credentials.');
        return self::SUCCESS;
    }

    private function checkReadiness(): void
    {
        foreach (['users', 'roles', 'user_roles', 'audit_logs', 'permissions', 'role_permissions', 'migrations', 'sessions'] as $table) {
            if (! Schema::hasTable($table)) {
                throw new RuntimeException("Missing required table: {$table}.");
            }
        }
        if (! Schema::hasColumn('roles', 'is_system')) {
            throw new RuntimeException('RBAC security marker roles.is_system is missing.');
        }
        foreach ([
            '2026_11_12_200000_add_rbac_protection_and_scope',
            '2026_11_12_230000_seed_crm_workflow_action_permissions',
            '2026_11_30_000000_create_sessions_table',
        ] as $migration) {
            if (! DB::table('migrations')->where('migration', $migration)->exists()) {
                throw new RuntimeException("Required migration is pending: {$migration}.");
            }
        }
        if (DB::table('users')->exists()) {
            throw new RuntimeException('Users already exist: this command is only for a new, empty review installation.');
        }
        if (DB::table('roles')->whereRaw('LOWER(role_name) = ?', ['super admin'])->count() > 1) {
            throw new RuntimeException('Duplicate Super Admin role names were found.');
        }
        $hasProtectedAdmin = DB::table('user_roles as ur')
            ->join('roles as r', 'r.role_id', '=', 'ur.role_id')
            ->whereRaw('LOWER(r.role_name) = ?', ['super admin'])
            ->exists();
        if ($hasProtectedAdmin) {
            throw new RuntimeException('A Super Admin has already been provisioned.');
        }
        if (DB::table('permissions')->count() < 1 || DB::table('role_permissions')->count() < 1) {
            throw new RuntimeException('Permission catalogue or role grants have not been seeded.');
        }
    }

    private function safeFailure(Throwable $error): string
    {
        // Only expose deliberately authored errors; avoid SQL/connection details.
        return $error instanceof RuntimeException
            ? $error->getMessage()
            : 'Database/schema validation failed. Check runtime configuration privately.';
    }
}

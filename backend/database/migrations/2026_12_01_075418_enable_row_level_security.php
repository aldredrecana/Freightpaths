<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Row Level Security (RLS) on every table.
 *
 * Who can see rows:
 * - freightpath_app (the running Laravel app): every row. Laravel already checks
 *   roles and ownership, so the database lets the app role through.
 * - freightpath_readonly (reports): only FINISHED trips and their history, plus
 *   drivers, trucks and roles. Sensitive tables (users, sessions, tokens, proofs,
 *   GPS) have no policy for it, so it sees 0 rows.
 * - anon / authenticated (Supabase's public REST API roles): no policy, so 0 rows.
 *
 * The table owner (migrations, seeders, tests) is not limited by RLS.
 */
return new class extends Migration
{
    private array $tables = [
        'migrations', 'users', 'password_reset_tokens', 'sessions',
        'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs',
        'personal_access_tokens', 'roles', 'drivers', 'trucks',
        'schedules', 'delivery_status_logs', 'location_pings', 'rest_periods',
        'incidents', 'delivery_proofs', 'driver_breaks',
    ];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");

            // The app role reads and writes every row (Laravel does the per-user checks).
            if ($this->roleExists('freightpath_app')) {
                DB::statement("DROP POLICY IF EXISTS app_full_access ON {$table}");
                DB::statement("CREATE POLICY app_full_access ON {$table}
                    FOR ALL TO freightpath_app USING (true) WITH CHECK (true)");
            }
        }

        if ($this->roleExists('freightpath_readonly')) {
            // Reports may see finished trips only.
            DB::statement('DROP POLICY IF EXISTS readonly_finished_trips ON schedules');
            DB::statement("CREATE POLICY readonly_finished_trips ON schedules
                FOR SELECT TO freightpath_readonly
                USING (status IN ('delivered', 'cancelled'))");

            // ...and the history rows of those finished trips.
            DB::statement('DROP POLICY IF EXISTS readonly_finished_logs ON delivery_status_logs');
            DB::statement("CREATE POLICY readonly_finished_logs ON delivery_status_logs
                FOR SELECT TO freightpath_readonly
                USING (EXISTS (
                    SELECT 1 FROM schedules s
                    WHERE s.id = delivery_status_logs.schedule_id
                      AND s.status IN ('delivered', 'cancelled')
                ))");

            // Lookup tables are not sensitive.
            foreach (['drivers', 'trucks', 'roles'] as $table) {
                DB::statement("DROP POLICY IF EXISTS readonly_read ON {$table}");
                DB::statement("CREATE POLICY readonly_read ON {$table}
                    FOR SELECT TO freightpath_readonly USING (true)");
            }
        }

        // The view must follow the RLS of whoever reads it, not of its owner.
        DB::statement('ALTER VIEW active_schedules SET (security_invoker = true)');

        // Supabase's public API roles get nothing (skipped on plain local PostgreSQL).
        if ($this->roleExists('anon')) {
            foreach ($this->tables as $table) {
                DB::statement("REVOKE ALL ON {$table} FROM anon, authenticated");
            }
            DB::statement('REVOKE ALL ON active_schedules FROM anon, authenticated');
        }
    }

    public function down(): void
    {
        DB::statement('ALTER VIEW active_schedules RESET (security_invoker)');

        DB::statement('DROP POLICY IF EXISTS readonly_finished_trips ON schedules');
        DB::statement('DROP POLICY IF EXISTS readonly_finished_logs ON delivery_status_logs');
        foreach (['drivers', 'trucks', 'roles'] as $table) {
            DB::statement("DROP POLICY IF EXISTS readonly_read ON {$table}");
        }

        foreach ($this->tables as $table) {
            DB::statement("DROP POLICY IF EXISTS app_full_access ON {$table}");
            // These three had RLS before this migration, so it stays on for them.
            if (! in_array($table, ['incidents', 'delivery_proofs', 'driver_breaks'], true)) {
                DB::statement("ALTER TABLE {$table} DISABLE ROW LEVEL SECURITY");
            }
        }
    }

    private function roleExists(string $role): bool
    {
        return DB::table('pg_roles')->where('rolname', $role)->exists();
    }
};
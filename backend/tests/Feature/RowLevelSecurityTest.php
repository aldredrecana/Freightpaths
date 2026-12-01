<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Row Level Security is on for every table, and the policies we explain in the defense exist. */
class RowLevelSecurityTest extends TestCase
{
    public function test_every_table_has_row_level_security_on(): void
    {
        $withoutRls = DB::table('pg_class')
            ->join('pg_namespace', 'pg_namespace.oid', '=', 'pg_class.relnamespace')
            ->where('pg_namespace.nspname', 'public')
            ->where('pg_class.relkind', 'r')
            ->where('pg_class.relrowsecurity', false)
            ->pluck('pg_class.relname')
            ->all();

        $this->assertSame([], $withoutRls, 'Tables without RLS: '.implode(', ', $withoutRls));
    }

    public function test_the_policies_exist(): void
    {
        $policies = DB::table('pg_policies')->where('schemaname', 'public')->get(['tablename', 'policyname']);
        $names = $policies->map(fn ($p) => $p->tablename.'.'.$p->policyname)->all();

        $this->assertContains('schedules.app_full_access', $names);
        $this->assertContains('users.app_full_access', $names);
        $this->assertContains('schedules.readonly_finished_trips', $names);
        $this->assertContains('delivery_status_logs.readonly_finished_logs', $names);
        $this->assertNotContains('users.readonly_read', $names);
    }

    public function test_the_view_follows_the_readers_rls(): void
    {
        $options = DB::table('pg_class')->where('relname', 'active_schedules')->value('reloptions');

        $this->assertStringContainsString('security_invoker=true', (string) $options);
    }
}
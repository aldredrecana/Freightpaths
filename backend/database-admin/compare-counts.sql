-- Run on the original AND on the restored database; the numbers must match.
SELECT 'users' AS table_name, count(*) FROM users
UNION ALL SELECT 'drivers', count(*) FROM drivers
UNION ALL SELECT 'trucks', count(*) FROM trucks
UNION ALL SELECT 'schedules', count(*) FROM schedules
UNION ALL SELECT 'delivery_status_logs', count(*) FROM delivery_status_logs
UNION ALL SELECT 'location_pings', count(*) FROM location_pings
UNION ALL SELECT 'rest_periods', count(*) FROM rest_periods
UNION ALL SELECT 'incidents', count(*) FROM incidents
UNION ALL SELECT 'delivery_proofs', count(*) FROM delivery_proofs
UNION ALL SELECT 'driver_breaks', count(*) FROM driver_breaks
UNION ALL SELECT '(RLS policies)', count(*) FROM pg_policies WHERE schemaname = 'public'
UNION ALL SELECT '(tables with RLS on)', count(*) FROM pg_class c JOIN pg_namespace n ON n.oid = c.relnamespace
          WHERE n.nspname = 'public' AND c.relkind = 'r' AND c.relrowsecurity;
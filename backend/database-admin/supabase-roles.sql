-- Restricted roles for production (Supabase). Run in Supabase SQL Editor.
-- Safe to run again. Real passwords are set separately (see the docs), never saved here.

DO $$
BEGIN
    IF NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'freightpath_app') THEN
        CREATE ROLE freightpath_app LOGIN PASSWORD 'change_me_app';
    END IF;
    IF NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'freightpath_readonly') THEN
        CREATE ROLE freightpath_readonly LOGIN PASSWORD 'change_me_ro';
    END IF;
END
$$;

GRANT USAGE ON SCHEMA public TO freightpath_app, freightpath_readonly;

-- Tables that already exist
GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA public TO freightpath_app;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO freightpath_app;
GRANT SELECT ON ALL TABLES IN SCHEMA public TO freightpath_readonly;
REVOKE INSERT, UPDATE, DELETE ON active_schedules FROM freightpath_app;

-- Tables created later by migrations (run as postgres)
ALTER DEFAULT PRIVILEGES FOR ROLE postgres IN SCHEMA public
    GRANT SELECT, INSERT, UPDATE, DELETE ON TABLES TO freightpath_app;
ALTER DEFAULT PRIVILEGES FOR ROLE postgres IN SCHEMA public
    GRANT USAGE, SELECT ON SEQUENCES TO freightpath_app;
ALTER DEFAULT PRIVILEGES FOR ROLE postgres IN SCHEMA public
    GRANT SELECT ON TABLES TO freightpath_readonly;

-- Check
SELECT rolname, rolcanlogin, rolsuper, rolbypassrls FROM pg_roles WHERE rolname LIKE 'freightpath%';
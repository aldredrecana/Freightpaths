-- Private bucket for proof-of-delivery photos and signatures.
-- Run once in Supabase: SQL Editor -> New query -> paste -> Run. Safe to run again.

-- 1) The bucket: private, max 2 MB per file, only JPEG and PNG.
INSERT INTO storage.buckets (id, name, public, file_size_limit, allowed_mime_types)
VALUES ('delivery-proofs', 'delivery-proofs', false, 2000000, ARRAY['image/jpeg', 'image/png'])
ON CONFLICT (id) DO UPDATE
SET public = false,
    file_size_limit = EXCLUDED.file_size_limit,
    allowed_mime_types = EXCLUDED.allowed_mime_types;

-- 2) Storage policy: the public API roles can never touch this bucket.
--    RESTRICTIVE means it wins even if someone adds a permissive policy later.
DROP POLICY IF EXISTS "delivery proofs: no public API access" ON storage.objects;
CREATE POLICY "delivery proofs: no public API access"
ON storage.objects
AS RESTRICTIVE
FOR ALL
TO anon, authenticated
USING (bucket_id <> 'delivery-proofs')
WITH CHECK (bucket_id <> 'delivery-proofs');

-- Check:
SELECT id, public, file_size_limit, allowed_mime_types FROM storage.buckets WHERE id = 'delivery-proofs';
SELECT policyname, permissive, roles, cmd FROM pg_policies WHERE tablename = 'objects';
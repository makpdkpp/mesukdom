# Customer document privacy migration

Customer document uploads now use the private `local` disk and the tenant-authenticated route `app.customers.documents.show`. Existing rows can still point at files under `storage/app/public`; changing the UI does not remove those already-public files.

Before a pilot on any hosting environment:

1. Take and verify a database and file backup.
2. Put the application in maintenance mode or otherwise pause customer-document uploads while migrating.
3. Run `php artisan customers:documents-private` and review the count and every missing-file warning.
4. Reconcile missing files from backup before proceeding; do not silently delete or rewrite their database records.
5. Run `php artisan customers:documents-private --apply`.
6. Confirm there are no public customer-document files left and that the command reports zero missing/failed files.
7. Smoke-test an authorized tenant download, a guest request, and a cross-tenant request. Confirm the direct `/storage/documents/...` URL no longer serves migrated files.
8. Resume uploads and record the result in the release checklist.

The apply operation copies each file to private storage, checks its SHA-256 digest, removes the public copy, then changes the database path. If a public source is missing but a previously verified private target exists, a rerun can finish updating the database path. If neither copy exists, the command reports it and leaves the row unchanged for reconciliation.

Do not treat local SQLite tests as proof that existing production files have been migrated. Confirm disk roots, permissions, symlinks, and backup/restore behavior with the actual Plesk host before running the command there.

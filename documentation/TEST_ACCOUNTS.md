# Initial administrator and isolated test accounts

InitialAccountSeeder is called by the normal DatabaseSeeder in local and production deployments. It provides a starter administrator identity (Municipal Administrator / admin@munialert.test) and requires a private INITIAL_ADMIN_PASSWORD; production also requires a real INITIAL_ADMIN_EMAIL. No shared password or demo residents are included. Set INITIAL_ADMIN_NAME/EMAIL/PASSWORD privately, run db:seed --force, and sign in with those credentials when ready. The starter administrator enrolls their own authenticator on first sign-in by default. The seeded local .test starter can use password-only sign-in when explicitly enabled in the local environment. Each sign-in challenge expires after a few minutes and can be started again until setup is complete. Reruns preserve existing accounts and never recreate a deleted starter admin. Manage administrators in Users > Administrator accounts. Deleting another administrator requires recent verification, protects the current and last active accounts, and preserves municipal history. A replacement administrator must enroll in MFA, accept the current policies and sign in before removing the starter.

Run from the project root:

```sh
npm run db:migrate
npm run db:seed
```

On Hostinger run `php artisan migrate --force` then `php artisan db:seed --force` in the private server directory. Configure INITIAL_ADMIN_NAME, INITIAL_ADMIN_EMAIL and INITIAL_ADMIN_PASSWORD in private .env first, clear configuration and protect/rotate the initial password after login. No plaintext password is supplied by this documentation. Change it in My profile; share any new admin password privately. Do not copy local account data into production.

### Optional password-only local setup

For a fresh local database, set `INITIAL_ADMIN_LOCAL_PASSWORD_ONLY=true` in `hazard-server/.env` before seeding. The setting applies to the seeded starter while `APP_ENV=local`, its email matches the configured `.test` address, and it still has the initial setup marker and no enrolled authenticator. Set a private `INITIAL_ADMIN_PASSWORD` and use the configured email and password to sign in. Accept the current policies in Settings to open the Users page.

Choose **Users → Create administrator**, give the replacement their initial password privately, and sign in to their account. Enroll their authenticator within 15 minutes and accept the policies. From that account, open **Users** and delete the starter. Its sessions are revoked and reseeding preserves the completed handoff. Turning off the local setting restores the starter’s existing MFA enrollment requirement.

When MFA applies on first sign-in, scan the authenticator QR code, confirm a code and save the recovery codes. Verifying email enables future email resets. Deployment seeds leave chosen credentials in place on later runs.

The old public demo accounts/CSV/seeder have been removed. Five known local demos were deleted on 24 November (three current samples and two older demo residents); two other existing accounts and report counts were preserved. No reserved .test account remains in the normal local database. Tests use independent synthetic browser users and random per-run passwords in guarded test databases. Browser fixture seeders refuse normal/local/production databases and are excluded from deployment artifacts.

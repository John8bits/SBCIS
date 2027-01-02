# SBCIS production deployment

**InfinityFree free hosting limitation:** This production profile is not deployable
there unchanged. InfinityFree does not provide custom PHP process environment
variables or the scheduled PHP CLI worker required below. The password-reset
EmailJS keys alone can be configured through the ignored
`config/email.local.php` file (see [password-reset.md](password-reset.md)), but
that does not satisfy the database, persistent cache, worker, and production
checks for the full SBCIS installation. Select a host with these capabilities
or separately redesign and verify the production infrastructure before treating
the site as deployment ready.

Use PHP 8.4 or 8.5 and MySQL 8 with the web server document root restricted by the supplied Apache `.htaccess`, IIS `web.config`, or equivalent Nginx rules. The repository root remains the application root for compatibility, so the server must deny HTTP access to `tools`, `database`, `config`, `docs`, tests, dot-directories, SQL files, database files, logs, and backups.

## Required environment

- `SBCIS_ENV=production`
- `SBCIS_DB_HOST`, `SBCIS_DB_NAME`, `SBCIS_DB_USER`, `SBCIS_DB_PASSWORD`
- `SBCIS_INTERPOLATION_CACHE_DIR`: absolute persistent directory outside the web root, writable by PHP and shared by every instance
- `SBCIS_TRUST_PROXY=1` only when a trusted reverse proxy terminates TLS and overwrites `X-Forwarded-Proto`
- `SBCIS_SESSION_IDLE_SECONDS` and `SBCIS_SESSION_ABSOLUTE_SECONDS` when the defaults of 30 minutes and 8 hours are unsuitable

The application refuses production startup when database settings or persistent interpolation storage are absent, when the database user is `root`, or when HTTPS is not detected. HTTPS responses receive HSTS. Do not enable proxy trust unless direct client traffic cannot reach the application server.

## Interpolation publication

Pre-create the persistent cache as a writable directory outside the web root;
paths resolving into the project are rejected. Do not enable QA mode in production.
Valid source data produces a screening estimate after server-side regeneration.
The software checks boundary membership, duplicate coordinates, support distance,
minimum input count, and exact-location reproduction. MAE, RMSE, and spatial span
are reported as diagnostics; they are not unpublished thresholds supplied by the
application. An administrator must inspect source provenance and diagnostics.
The surface is an estimate for reference and planning, never a signed engineering
recommendation or substitute for site investigation. Policy version 5 invalidates
older cache artifacts; regenerate with the normal server configuration after upgrade.

## Scheduled regeneration

Run `php tools/regenerate-interpolation.php` from a single controlled worker after data changes and at a regular recovery interval. Restrict the command to the deployment service account. Monitor non-zero exit codes and the interpolation status shown in the admin GIS page.

The measured worker guard is 10,000 joined observation rows. Larger snapshots are rejected before generation because a 50,000-row preparation exceeded a 128 MB PHP worker. Split/review the source data or provision and re-benchmark a dedicated higher-memory worker before raising this limit.

## Database migrations

Back up the database, then apply these additive migrations in order before switching application traffic:

1. `database/auth_security_migration.sql`
2. `database/location_integrity_migration.sql`
3. `database/governance_migration.sql`
4. `database/password_reset_migration.sql`
5. `database/compiled_data_import.sql`
6. `database/municipality_dataset_migration.sql` if the dataset tables and source columns are absent
7. `database/municipality_import_modes_migration.sql` if the import modes are absent
8. `database/sbc_recommendations.sql` on MySQL 8.0.16 or later
9. `database/sbc_workbook_entries.sql` for checked workbook values
10. `database/municipality_workbook_images.sql` for embedded workbook pictures and source record numbers
11. `database/municipality_workbook_picture_scope.sql` on existing installations whose workbook image table lacks `related_groups`

Check the [SBC rollout and review guide](sbc-recommendations.md) before upgrading. Enable PHP GD for report page validation. Set the request limit high enough for the full batch, including multipart overhead.

### Municipality Data and report images

Run `composer install --no-dev --optimize-autoloader` with the PHP version serving SBCIS. Enable ZIP, XML, mbstring and GD with JPEG and PNG. On Windows, check the loaded configuration with `php --ini`, enable `extension=gd` and `extension=zip` once in that file, restart the PHP worker and check `php --ri gd` and `php --ri zip`. Allow 40 MiB per workbook and up to ten 5 MiB images per report. The application validates image limits individually.

Import municipality borehole and soil workbooks through **Municipality Data**. The browser uploads workbooks over 7 MiB in 2 MiB chunks (up to 48 MiB per workbook); the server-side workbook limit is 64 MiB. For direct-upload fallback, set `upload_max_filesize=64M`, `post_max_size=72M` and `memory_limit=256M` in the PHP runtime serving the admin page. Allow the same request size at the reverse proxy or web server. Provide a writable PHP upload directory and system temporary directory. Use a MySQL packet limit of at least 16 MiB for picture backups and restores. **SBC Interpolation** imports only project measurement workbooks using its template, up to 4 MiB; do not upload the municipality workbook there.

Before switching traffic, run `php tools/test-production-readiness.php` against the target database and verify the settings in the web PHP runtime. Import `DATA.xlsx` through **Municipality Data → Import workbook → Replace Entire Dataset**. After confirmation, expect 1,887 rows across 19 municipalities, 1,679 normalized soil layers, 208 rows retained for review, and 98 stored picture entries including two unassigned reports. The Excel export shows one preview per borehole and preserves any other linked pages in **Additional Pictures**. The **Picture Review** tab preserves pictures without a confirmed borehole. Re-import the original XLSX export to preserve these tabs, their embedded images, and their row links. Keep `config/municipality_picture_corrections.php` with the deployed code to apply the reviewed links for the original `DATA.xlsx`.

Run the local server from the project root with these extensions enabled.

```powershell
php -d upload_max_filesize=64M -d post_max_size=72M -d memory_limit=256M -S localhost:8000
```

### Legacy compiled tables

The old admin link redirects to Municipality Data. Upload a municipality XLSX there. Its preview lasts up to 30 minutes.

Run the Compiled Data SQL once against the intended database before serving the
updated admin page. It preserves existing records and registers the Sheet3 and
DP1 sheets. On a fresh database it also loads their initial reference rows.
Rerunning the updated script preserves admin replacements and renamed sheets.
Use the updated script for future deployments.

The legacy controller uses 15-minute previews.
Keep session files outside the web root and use shared session storage or
sticky sessions for multi-instance deployments. Deny direct web access to
`vendor/` using the applicable server configuration.

The CSV template is available on the New Sheet and Replace Data forms. Use
UTF-8 and comma separators. A complete coordinate pair may be reused when both
coordinates are blank and there is one matching pair for the same municipality,
barangay, and borehole in the current section. Blank rows separate sections.
Replace Data removes the active sheet’s previous rows after confirmation, so
export or retain the source file if you need to restore a prior version.

For integration checks, run `php tools/test-compiled-data.php` with PHP
ZIP enabled. The test reads the local baseline and creates and drops its own
temporary MySQL databases. It needs permission to create those test databases.

Configure the server-side email API and public base URL as described in
[password-reset.md](password-reset.md) before advertising password recovery.

Run `php tools/test-production-readiness.php` using the deployment database account afterward. Existing out-of-bound boreholes are retained and flagged; no migration deletes or rewrites research values.

## Web-server checks

Before traffic is enabled, verify that `/tools/`, `/database/`, `/config/`, `/docs/`, `/db.db`, `/.git/`, and SQL/backup extensions return 403 or 404. Verify HTTP redirects to HTTPS and that security headers are present on HTML, JSON, and error responses.

## Rollback

Keep the pre-deployment application artifact and an encrypted database snapshot. If rollback is required, stop writes, preserve a separate copy of any post-deployment data, restore the pre-deployment database snapshot into the intended database, deploy the prior application artifact, and repeat the access/security checks before reopening traffic. Do not run the prior application against the migrated live database: it does not understand archived-state semantics.

## Post-deployment monitoring

- Alert on repeated login failures/throttling and unexpected administrator/audit events.
- Alert on interpolation worker non-zero exits, failed/review-required state, or revision lag.
- Monitor PHP/database errors, HTTP 5xx rates, map API latency, and truncated viewport responses.
- Confirm backup completion and periodically repeat the isolated restore test.
- Review out-of-bound and configured domain-warning records without changing research values automatically.

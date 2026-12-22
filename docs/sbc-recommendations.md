# SBC recommendations and map guide

## Read a borehole record

Open GIS Map and zoom to a green point, or use Locations to search for a borehole ID. Tap, click or focus a point and press Enter or Space. At coincident points, use **Boreholes at these coordinates** to switch records. Check the code and project before continuing. The panel shows recorded depth intervals, soil data and SPT values. It stays open when the pointer leaves.

Choose **View SBC**. Each table contains the recorded depth, width, foundation type, capacity, type of capacity and conditions for each row. Missing values display as **Not recorded**. When present, project-wide and borehole-specific recommendations appear separately. Neither overrides the other. Check the report before interpreting any apparent conflict.

**View Original SBC Recommendation** appears within a section only when accessible pages exist. Use Previous, Next and Zoom, then scroll or swipe to inspect details. Use Back to return to the report or borehole, or close the dialog with × or Escape. No map navigation is required.

The eye control toggles the published interpolation. A fresh page and Reset start with a clear map. The Map data panel explains availability. Area estimates, area summaries, measurements and distance tools remain separate from report recommendations.

## Check workbook values

When a borehole has no report, **View SBC** can show a separate **Workbook SBC values** table. Each row gives its worksheet cell and the recorded layer depth. The note above the table identifies the source cell or merged range. A ≤ sign marks an upper limit. Only clearly labelled metre values populate the dimension columns. Check the original note for ranges, minimums, other units and compound sizes.

In **Bearing Capacity → Review workbook data**, select the municipality, barangay and borehole record. The records here match the source workbook. Report scope and project membership still require confirmation from the original report. Saving a report takes priority over workbook values on the public map.

After a municipality import, check the unchanged XLSX against the active rows. From the repository root, run the preview first and inspect its counts.

```text
php tools/encode-workbook-sbc.php "path/to/COMPILED DATA.xlsx"
php tools/encode-workbook-sbc.php "path/to/COMPILED DATA.xlsx" --apply
```

The command checks the file fingerprint, import links, cell values, foundation notes and measured capacities. It skips blank capacities and inactive or unlinked rows. It writes checked entries in a single transaction and leaves existing measurements, memberships and reports intact. Rerunning it on the same rows skips matching entries. Replacing an import hides the old evidence. Run the check again with the replacement source.

## Administrator workflow

1. Save or locate the borehole in **Soil Records**. Choose **Verify project** or its linked project name. This opens the existing **Bearing Capacity** workspace. Project assignment does not require re-saving the layers.
2. Select a project from the search results or choose **New project** and enter its official name and location. Use the full official title, including a distinguishing report or contract identifier if needed. Project name and location together must be unique.
3. Expand **Manage project associations**. Verify the borehole code, record number, location and original report. Imported project text is a review aid. Assign only confirmed members. Repeat for each verified borehole. To correct an assignment, select another project and assign it or choose Unlink. Reassignment immediately changes access to shared recommendations. A borehole-specific report must be reviewed and removed before moving its borehole. Preserve the original source and take a backup before removal.
4. Select **Project-Wide** for a report that explicitly applies across the verified site, or **Borehole-Specific** and a verified member. The form loads the current entry. If the source scope is unclear, leave it unencoded pending review.
5. Record the report reference if available. Use **Add Recommendation** for each additional condition in source order. Record allowable and ultimate values on separate rows. Do not substitute a layer depth for a foundation depth or a measured or interpolated value for a recommendation. Enter verified m and kPa values only. Preserve other parameters, qualifiers and units in the conditions field. If the source uses incompatible units, obtain a verified conversion and document the original units and conversion before entering it.
6. Add JPG, JPEG or PNG screenshots and check the preview and page order. Replace or remove individual pages as needed. New and replacement pages start private. Only approve a page for public viewing after verifying rights and redacting sensitive text and metadata. The uploaded bytes are preserved. Signed-in administrators can see private pages. Check the public view in a signed-out browser.
7. Save and confirm the project and scope. Text and source references become public for eligible boreholes immediately. Reopen to edit, remove a row and update, or remove the whole recommendation with its images. Changes are transactional. A stale version is rejected. Preserve your draft before reloading a conflicting edit.

The measured soil-layer table remains below the editor. Workbook mergers cannot silently change the imported project identity of a linked borehole. A replacement that would delete a linked record stops for review. Never unlink merely to bypass that check. Archive hides the borehole and its map pages. Restoring the same record restores its verified membership.

## Upgrade and deployment

Follow [production deployment](deployment.md) for the existing site, TLS, access rules, worker and environment settings. Use PHP 8.2+ with PDO MySQL, mbstring and GD supporting JPEG and PNG, and MySQL 8.0.16+ with InnoDB. Enable GD in the serving PHP configuration and restart the PHP worker. The local CLI and restarted development server load GD and ZIP from php.ini. Verify the target server separately using its active PHP configuration.

1. Pause writes and take a full database backup outside the web root. Keep a copy of the previous application. Confirm the target with `SELECT DATABASE()`. Compare counts of boreholes and soil layers before and after. First rehearse the migration and restore on an isolated copy.
2. Check for `boreholes.source_dataset_id`, `soil_layers.source_spt_text` and the municipality dataset tables. If all are absent on an otherwise up-to-date legacy installation, run [municipality_dataset_migration.sql](../database/municipality_dataset_migration.sql) once. It adds source columns and makes latitude and longitude nullable for unmapped imports. If `municipality_dataset_rows.is_current` and `municipality_dataset_imports.import_mode` are absent run [municipality_import_modes_migration.sql](../database/municipality_import_modes_migration.sql) once. Skip applied migrations. Inspect partial schemas individually. MySQL DDL commits implicitly.
3. Run [sbc_recommendations.sql](../database/sbc_recommendations.sql) in the selected schema with a migration account. For example, from the MySQL client at the repository root run `SOURCE database/sbc_recommendations.sql`. It creates five tables if absent and never seeds, deletes or rewrites existing engineering records. Then run `SOURCE database/sbc_workbook_entries.sql` for the workbook evidence table. Deploy all changed PHP, JavaScript and CSS together after the tables exist. Clear any external asset caches.
4. Allow 5 MiB per image, 10 pages per report and up to 16 megapixels per page. Set `upload_max_filesize` to at least `10M` for workbook support, `post_max_size=54M`, `max_file_uploads=10` or higher and provision the proxy for the full request. The test server used `memory_limit=256M`. Allow at least 16 MiB for MySQL client and server packets when restoring hex-encoded pages. The authenticated SQL backup includes private report images. Protect it according to [disaster recovery](disaster-recovery.md).
5. Check a signed-out map, a signed-in administration page, reports, image controls and a backup restoration before opening traffic. Run `php tools/test-sbc-recommendations.php` and `php tools/test-backup-restore.php` with a test account allowed to create isolated databases. For application rollback, restore the prior code and leave the additive tables intact. If database recovery is necessary, restore into a separate database and reconcile subsequent writes before switching.

## Storage and verification

One verified project per borehole is enforced by the membership key. Each project may have one current shared report and one current report per member. A composite foreign key prevents mismatched targets. Each report groups a source reference, up to 100 ordered conditions and up to 10 ordered pages. Numeric values retain up to 11 whole digits and nine fractional digits including reported trailing zeros. Only depth may be zero. Missing depth or width remains null. The editor does not keep historical report versions. Use protected backups for history.

Image bytes are stored in MySQL under generated integer keys. No client-provided filename becomes a filesystem path. The endpoint checks session, membership, page visibility, active borehole and public boundary on retrieval. Saves require an administrator session and CSRF token. The existing audit log records project creation, membership and recommendation changes.

Each unassigned borehole needs a membership review. Soil layer values remain measurements. Review legacy description and foundation text against the original source before encoding recommendations. This query lists records without verified membership.

```sql
SELECT b.borehole_id, b.borehole_code, b.source_project, b.archived_at
FROM boreholes b
LEFT JOIN sbc_memberships m ON m.borehole_id = b.borehole_id
WHERE m.borehole_id IS NULL
ORDER BY b.borehole_id;
```

See [verification results and screenshots](sbc-verification.md).

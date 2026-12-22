# SBCIS verification and changed files

## Local result

The configured MySQL database was missing the two existing municipality migrations. A research SQL backup was taken and restored into an isolated database before rehearsing the upgrade. The two prerequisite migrations and the new SBC migration were then applied to the configured local schema. Reapplying the SBC migration preserved the schema and data.

All original columns, read in primary-key order, matched before and after migration by SHA-256 of the serialized rows. Counts remained 121 boreholes and 460 soil layers. No recommendations, memberships or test projects were inserted into the configured schema. At that stage each borehole still needed source verification. Twenty-nine coordinate pairs are shared by multiple records. The coordinate selector identifies separate records without assigning any project.

The following checks used PHP 8.5, MySQL 8, Node 24 and headless Chrome on Windows. Screen dimensions were emulated. Report and image changes used a separate database and test administrator.

| Status | Check | Observed result |
| --- | --- | --- |
| Pass | Public, embedded, homepage and administrator maps | Neutral points and boundary lines, no initial surface or legend. Tested selection in all four views. |
| Pass | Overlay | The first run used a browser fixture. After the merge the live screening result also passed the initial hidden state, geometry, legend, toggle and reset checks in standalone and embedded views. |
| Pass | Record navigation | Click, keyboard, emulated touch, search, coincident-point selection, Back and Escape. Map center and zoom matched after returning. A forced request failure recovered on Retry. |
| Pass | Map regression | Location search, municipality and barangay filters, reset, basemap and zoom, measurement boundaries, site dragging, distance and clearing. |
| Pass | Report retrieval | Two verified members shared one project report. A specific report appeared only for its member. A third borehole in the same area received neither. Tested null fields, source precision, distinct allowable and ultimate rows and no-report state. |
| Pass | Editor | Created a project, assigned and unlinked members, saved multiple rows, reloaded, updated, removed a row and deleted a recommendation. Invalid image submission preserved draft text. |
| Pass | Original pages | PNG upload, preview, order change, multiple pages, zoom, JPEG replacement, removal, private/public filtering, wrong-project denial and unavailable state. Used test images because no authorized report was supplied. |
| Pass | Access and integrity | Anonymous administration, missing CSRF, invalid scope, stale version, duplicate row, negative capacity and foreign page ID rejected. Verified rollback, audit entries, archive protection and blocking a workbook match with changed project identity. |
| Pass | Automated checks | All 21 PHP suites, five Node suites, two PowerShell HTTP suites and three headless Chrome harnesses passed. The HTTP checks exercised a current screening surface and an isolated empty publication cache. |
| Pass | Password reset | Configured fallback, environment override, throttling, token expiry, single use and password update. Local mail credentials were preserved. |
| Pass | Import and image endpoints | Tested the legacy redirect and current Municipality Data upload, validation download, cancellation, confirmation and replay. Legacy CSV replacement, rollback and worksheet selection passed separately. Authenticated multipart PNG and JPEG uploads returned identical bytes. Invalid images, mismatched extensions and anonymous image requests were rejected. |
| Pass | Municipality workbook | Isolated replacement, merge, repeat upload, selected replacement, backup, rollback, stale preview and manual-record retention passed with the local workbook. |
| Pending | Original report sign-off | No reports or approved images were supplied. Physical devices, non-Chromium browsers, production load and deployment remain outside these local tests. |

## Workbook audit on 22 December 2026

The local file `Downloads/COMPILED DATA.xlsx` has SHA-256 `205c55f3cfe2dc77b2e62235e62cf189f390bd8112786070197459adb94c5af7`. The configured database recorded a merge of this exact file at 14:16:35 local time. The migration counts above describe the earlier baseline. The merge added 222 boreholes and 1,006 layers. The post-merge snapshot has 343 active boreholes and 1,466 layers. All five SBC tables were empty. QA did not assign projects, publish recommendations or change measurements in this database.

| Review | Finding |
| --- | --- |
| Import ledger | The 19 municipality tabs contained 1,256 rows. Merge marked 1,006 new, 112 invalid and 138 ambiguous. The separate replacement test accepted 1,142 layers under replacement rules. Its results were discarded. |
| Current import | All 1,006 linked layers matched their sheet, row, group, file hash, source identity, depths, soil classification, SPT, bearing capacity and raw foundation text. The 222 groups include 158 verified, 37 missing, 21 invalid and 6 suspicious locations. The last three categories remain outside GIS. |
| Legacy records | All 460 layers across 121 boreholes had a matching sequence of depths, soil classification, SPT and capacity under the corresponding municipality, barangay and borehole code. The review included Sheet3 and DATA CONSOLIDATION as supplemental evidence. Each borehole matched at least one coordinate pair at seven decimal places. Eight had a conflicting pair on another tab. |
| Foundation notes | Twenty-one legacy boreholes differ from at least one worksheet. Ten lack an exact note match on every matching worksheet. Nine of these have no saved note and one has split text. Matching ignores case, spacing and repeated copies of the same note. Merged ranges appear in brackets. Raw matches on imported rows preserve blank cells within merged ranges. |
| Potential overlap | 95 legacy boreholes with 392 layers have the same full measurement sequence under the same local code as a linked import. Compare each pair using the **Also linked to ID** column before using totals or editing data. The audit leaves both records intact. |
| Official recommendations | The workbook contains layer data and foundation notes. It cannot establish who approved a recommendation, which project members it covers or which report page supports it. No original reports or approved screenshots were available. Report scope remains unverified for every borehole. |

### Repeat the checks

Run the following commands from the project root with a local MySQL account allowed to create temporary databases. The audit reads a read-only database snapshot. Save the CSV privately outside the web root. Worksheet references, coordinate comparisons and legacy note comparisons follow the same order, separated by vertical bars. A coordinate match alone never creates an association.

```powershell
$env:SBCIS_MUNICIPALITY_TEST_WORKBOOK = Join-Path $HOME 'Downloads/COMPILED DATA.xlsx'
php tools/audit-sbc-sources.php $env:SBCIS_MUNICIPALITY_TEST_WORKBOOK | Set-Content -Encoding utf8 "$env:TEMP/sbc-source-review.csv"
php tools/test-municipality-dataset.php
php tools/test-municipality-import-modes.php
php tools/test-compiled-data.php
php tools/test-password-reset.php
php tools/test-sbc-recommendations.php
& ./tools/test-interpolation-http.ps1 -BaseUrl http://localhost:8000 -ExpectScreening
```

Use `-ExpectScreening` and `tools/test-interpolation-browser.html?screening` when a current screening surface exists. Omit both switches on a server with no published surface.

## Screenshots

These screenshots come from local browser testing. The labels **QA only** and **QA fixture** identify temporary records in the test copy. Values and the map screenshot used for image navigation have no engineering significance.

| View | Capture |
| --- | --- |
| GIS overview | [Desktop](sbc-screens/overview.png) and [mobile](sbc-screens/mobile-map.png) |
| Borehole | [Desktop](sbc-screens/selected.png) and [mobile shared coordinates](sbc-screens/coincident.png) |
| Recommendation | [Combined scopes](sbc-screens/report.png), [mobile](sbc-screens/mobile-report.png) and [no recommendation](sbc-screens/empty.png) |
| Page viewer | [Mobile test image](sbc-screens/mobile-image.png) |
| Administrator | [Project setup](sbc-screens/projects.png), [conditions](sbc-screens/conditions.png) and [mobile entry](sbc-screens/mobile-conditions.png) |

## File inventory

| Area | Added | Modified |
| --- | --- | --- |
| Data and services | `database/sbc_recommendations.sql`, `app/Models/SbcRepository.php`, `app/Controllers/sbc.php` | `app/Models/geotechnical_data.php`, `app/Models/data_export.php`, `app/Services/AdminDataService.php`, `app/Services/MunicipalityDatasetService.php`, `app/Services/MunicipalityImportService.php` |
| GIS | `src/js/sbc-map.js` | `src/js/gis.js`, `src/js/hero-map.js`, `src/js/interpolation.js`, `src/css/gis.css`, `src/css/map-theme.css`, `views/partials/map_explorer.php`, `views/home_map_preview.php`, `views/map_embed.php`, `config/ProductionConfig.php` |
| Administrator | `views/partials/sbc_editor.php`, `src/js/sbc-editor.js`, `src/css/sbc-editor.css` | `views/admin/admin_data_page.php`, `views/admin/soil_records.php` |
| Tests in tools/ | `test-sbc-recommendations.php`, `audit-sbc-sources.php` | `test-compiled-data.php`, `test-password-reset.php`, `test-interpolation-http.ps1`, `test-backup-restore.php`, `test-data-export.php`, `test-distance-measure-browser.html`, `test-hero-map.js`, `test-home-map-preview-browser.html`, `test-interpolation-browser.html`, `test-interpolation.js`, `test-map-interpolation.js`, `test-municipality-dataset.php`, `test-municipality-import-modes.php`, `test-null-measurements.js` |
| Documentation in docs/ | [sbc-recommendations.md](sbc-recommendations.md), `sbc-verification.md` and the eleven captures linked above in `sbc-screens/` | `deployment.md`, `disaster-recovery.md` |

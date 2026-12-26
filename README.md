![SBCIS — 3D illustration of coastal terrain, boreholes and subsurface soil layers](docs/sbcis-hero.png)

# Southern Leyte Soil Bearing Capacity Information System

SBCIS connects subsurface investigation records to a map of Southern Leyte, Philippines. Visitors can explore a municipality, narrow the search to a barangay and inspect soil layers by depth. Administrators can import workbooks, review source records and manage the estimates shown on the map.

[Local setup](#local-setup) · [Request flow](#how-the-map-works) · [Contributing](#contributing) · [Deployment](docs/deployment.md)

## Reading the map

Start at **GIS Map**, select a municipality and choose a barangay. The area panel summarizes the available boreholes and layers. To investigate a value, check its source and depth before comparing it with another record.

| Data | What it tells you | What to check |
| --- | --- | --- |
| Soil layer | A recorded interval in one borehole, with soil description, SPT N-value and bearing capacity where available | Depth range in metres and capacity in kPa. A missing measurement differs from a recorded zero. |
| Area summary | An aggregate across records in the selected location | Sample count and coverage. A single average can hide variation with depth. |
| Interpolated surface | A spatial estimate based on nearby observations | Availability, support distance and diagnostics in the [interpolation guide](docs/interpolation.md). |
| Report recommendation | A project or borehole recommendation tied to specific conditions | Foundation type, width, depth and [original report pages](docs/sbc-recommendations.md). |

Use estimates for preliminary planning. Site-specific design requires investigation and professional engineering review.

## Local setup

Use PHP 8.4 or 8.5, Composer, MySQL 8.0.16+ and Node.js for the JavaScript checks. Enable PDO MySQL, mbstring, SimpleXML, XML, ZIP and GD with JPEG and PNG support.

### 1. Install dependencies

~~~sh
git clone https://github.com/John8bits/SBCIS.git
cd SBCIS
composer install
composer check-platform-reqs
~~~

### 2. Connect a development database

Create an empty local database named `sbcdb`. Restore a sanitized snapshot matching your checkout using the MySQL client. Replace the example path with the path to your snapshot.

~~~sql
USE sbcdb;
SOURCE /path/to/sanitized-snapshot.sql;
SHOW TABLES;
~~~

Check for `municipalities`, `barangays`, `boreholes`, `soil_layers` and the `v_geotechnical_map_data` view. For older schemas, review the [ordered migrations](docs/deployment.md#database-migrations) against the snapshot first. The database directory also contains historical imports and deletion scripts. Running every SQL file can remove records.

Copy `config/database.local.example.php` to `config/database.local.php` if the local file is absent. Set the host, database, username and password for your development account. Keep credentials out of commits.

### 3. Start the application

From the repository root, run the development server on loopback. PHP's built-in server ignores Apache access rules.

~~~sh
php -S 127.0.0.1:8000
~~~

Open [the homepage](http://127.0.0.1:8000/) and [GIS Map](http://127.0.0.1:8000/views/gis.php). Select an area with known records and compare one layer against your snapshot. An empty database cannot demonstrate the map workflow.

For a database with zero administrators, set `SBCIS_BOOTSTRAP_EMAIL` and `SBCIS_BOOTSTRAP_PASSWORD` in a temporary shell session. Use a unique password of at least 12 characters. Run `php tools/bootstrap-admin.php` and clear both variables immediately. The script creates the first super administrator and refuses to run once an account exists.

## How the map works

The PHP entry points load [bootstrap.php](config/bootstrap.php). The [homepage](index.php) starts the session and redirects signed-in administrators to their dashboard. The [GIS view](views/gis.php) loads the shared Leaflet interface.

1. [gis.js](src/js/gis.js) reads the visible map bounds and requests boreholes in west, south, east, north order.
2. [boreholes.php](app/Controllers/boreholes.php) forwards the request to [BoreholeController](app/Controllers/BoreholeController.php). It accepts GET requests and validates the bounding box, search and result limit.
3. [GeotechnicalRepository](app/Models/GeotechnicalRepository.php) reads the requested window from MySQL. The controller filters public results through [BoundaryService](app/Services/BoundaryService.php).
4. The browser receives records and pagination metadata. When `truncated` is true, narrow the map window before treating the results as complete.

Try this request against the running local server. The coordinates are an example window and the result count depends on your data.

~~~sh
curl "http://127.0.0.1:8000/app/Controllers/boreholes.php?bbox=124.8,10.0,125.4,10.6&limit=10"
~~~

Expect JSON with `records`, `count`, `limit` and `truncated`. A malformed bounding box returns HTTP 400. A POST returns HTTP 405. The supported limit is 1–2,000.

### From workbook to published estimate

Administrators review workbook data before confirming an import. Follow [MunicipalityImportService](app/Services/MunicipalityImportService.php) for normalization and [WorkbookSbc](app/Services/WorkbookSbc.php) for workbook capacity values. Preserve source row references so reviewers can trace discrepancies back to the workbook.

After source changes, run `php tools/regenerate-interpolation.php` against the development database. The generator checks the input locations and support for the estimate. [Publication policy](app/Services/InterpolationPublicationPolicy.php) determines eligibility, and [result storage](app/Services/InterpolationResultStore.php) handles the generated output. Check the admin GIS status and review diagnostics before interpreting a new surface.

## Contributing

Create a branch from the current default branch. Pick one behavior to change and reproduce it before editing. For example, if a missing measurement appears as zero, compare the database field, JSON response and rendered label to find where the value changed.

| Change | Start here | Verify |
| --- | --- | --- |
| Map interaction or styling | [Views](views/), [JavaScript](src/js/), [CSS](src/css/) | Check desktop and mobile layouts, keyboard navigation and empty results. |
| Queries or API responses | [Controllers](app/Controllers/), [models](app/Models/) | Compare public and administrator results for the same bounds. |
| Spreadsheet imports | [Services](app/Services/), [database scripts](database/) | Compare source rows, accepted layers and records held for review. |
| Estimates | [Interpolation settings](config/InterpolationConfig.php), [map overlay](src/js/interpolation.js) | Check stale, unavailable and regenerated results. |

Run these map checks from the project root without a database connection.

~~~sh
node tools/test-null-measurements.js
node tools/test-hero-map.js
~~~

Lint each changed PHP file with `php -l path/to/file.php`. Use a disposable database for integration tests that modify records. See the [SBC verification guide](docs/sbc-verification.md) for report checks.

In your pull request, describe the observed behavior, expected result and steps to reproduce. Include the checks you ran, screenshots for interface changes and migration or recovery steps for schema changes. Use anonymized examples for data issues.

## Operations

- [Deployment](docs/deployment.md) covers server access rules, environment variables, migrations and the scheduled interpolation worker.
- [Disaster recovery](docs/disaster-recovery.md) covers backup and restore procedures.
- [Password reset](docs/password-reset.md) explains email configuration and the recovery flow.
- [Scalability](docs/scalability.md) describes query performance and benchmarking.

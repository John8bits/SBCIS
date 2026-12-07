# SBCIS source reconciliation and import audit - 2026-12-05

## Sources reopened

- `COMPILED DATA (1).xlsx` (DATA CONSOLIDATION, SUMMARY OF BOREHOLE RECORDS, Sheet3, dp 1, dp2).
- `sbcis_soil_layers_2026-12-05 (1).csv` (132 soil-layer rows, 44 distinct borehole codes).
- `sbcis_boreholes_2026-12-05.csv` (44 boreholes with codes, directory IDs/names, coordinates, depths and archive status).
- Schema evidence: `database/sbcdb.sql`, `database/db_backup12226.sql`, `database/location_integrity_migration.sql`.

The prior reconciliation CSV was not available as an attachment or in the workspace. This report and CSV were rebuilt from the original workbook and both system exports. The rebuilt reconciliation covers **325 workbook borehole groups / 1,441 source layer rows**.

## Reconciliation of prior 58 candidates

The prior summary's **58 boreholes / 237 layers** was reconstructed from its named DATA CONSOLIDATION groups (53/208) plus Sheet3 Silago-Awayon (3/9) and dp 1 Malitbog-Tigbawan (2/20). All 58 were compared with both current exports. **54 boreholes / 225 layers** are included in the SQL. Four candidates are excluded: Tomas Oppus-Hinagtikan BH-1 (3 layers) has blank coordinates on its own source rows; Silago-Awayon BH-1/2/3 (9 layers) have 10-decimal coordinates, while the destination schema only stores 7 decimal places, so importing would round source coordinates. Coordinates are never carried from one borehole identity to the next.

The 54 included records have complete municipality/barangay/BH identity, explicit valid decimal coordinates exactly representable by the target schema, increasing depth endpoints, nonblank soil classification, integer-compatible SPT, nonnegative numeric SBC, no exact borehole-code match in the supplied exports, and no coordinate collision with any exported borehole at 7 decimal places. Source coordinates shared by distinct BH IDs within one named site are kept; any corresponding coordinate collision with an existing target record blocks the import.

## Existing system duplicate check

The supplied exports contain **44 borehole codes and 132 layer rows**. There are no repeated borehole codes and no repeated (borehole code, layer number) keys. Nine coordinate clusters contain more than one borehole; those are shared coordinates, not duplicate identities. The SQL blocks if any staged identity or coordinate conflicts with the actual target database.

## Import contents and safeguards

The SQL includes **54 boreholes / 225 layers** from the prior 58-candidate scope. Borehole codes use `MUNICIPALITY-BARANGAY-BH-N`; there are no S3/DP1 source-sheet prefixes. Municipality and barangay IDs are resolved by exact names at runtime; no directory records are inserted.

The phpMyAdmin SQL uses an InnoDB transaction inside a temporary dated stored procedure. It rolls back unless directory lookups are unique, there are no existing code/coordinate conflicts, expected insert counts are present, both INSERT revision triggers are found, and the interpolation revision advances by 279 (54 borehole + 225 layer trigger increments). The schema uses triggers for revision advancement, so the SQL does not update the revision manually. It includes post-commit detail queries. Creating the temporary routine requires the database account to have `CREATE ROUTINE` and `DROP ROUTINE` privileges. No live database was accessed or changed.

## Schema mapping limits

The schema has no dedicated `project` or `foundation_condition` column. Site identity is retained in the generated borehole code. Nonblank source foundation-condition text is carried in `soil_description`; source classification is copied exactly to both `soil_type` and `soil_classification`. Coordinate values over 7 decimal places are excluded rather than rounded.

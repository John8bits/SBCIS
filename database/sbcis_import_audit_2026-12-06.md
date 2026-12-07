# SBCIS import re-audit - 2026-12-06

## Result of the first phpMyAdmin attempt

The earlier SQL attempt rolled back. It did not add boreholes or soil layers, and the interpolation revision stayed at 38. Its `54 rows inserted` and `225 rows inserted` messages were for temporary staging tables only. The failure was the saved-directory lookup: 54 candidate borehole rows could not resolve their municipality/barangay names.

## Full saved-directory check

The read-only directory detail output confirms the current saved lists: Bontoc has Anahao, Divisoria, Esperanza, and Pangi; Hinunangan has Nava; Liloan has Anilao; Malitbog has Abgao, Cabul-anonan (Pob.), and Cantamuac; Tomas Oppus has Maslog. Hinundayan and Libagon have no saved municipality rows. None of the included target barangay names appears in those saved lists.

The project's cached official PSGC directory snapshot was fetched 2026-12-04. The revised import uses canonical official names and codes for the 21 municipality/barangay pairs included in this batch. It adds two missing municipalities (Hinundayan and Libagon) and the 21 official barangay rows only if they are absent. Those directory inserts are in the same transaction as the borehole and layer inserts.

Unresolved candidate locations stay excluded: Libagon `Kawayan` is not an exact PSGC barangay name (`Cawayan` exists), and Malitbog `Tigbawan` is ambiguous between official `Tigbawan I` and `Tigbawan II`. The earlier exclusions also remain: three Silago-Awayon boreholes exceed the target coordinate precision (`DECIMAL(10,7)`), and Tomas Oppus-Hinagtikan BH-1 has no coordinates on its own source rows.

## Final import scope

- **50 boreholes / 198 soil layers**, all from `DATA CONSOLIDATION`.
- Complete for database fields: location, borehole identity, source-precision-compatible coordinates, depth, soil classification, integer-compatible SPT and numeric SBC.
- Absent by borehole code and coordinates from the supplied 2026-12-05 exports. The revised SQL repeats these checks against the live target immediately before inserting.
- No duplicate staged borehole codes or layer keys.
- Revision validation: the diagnostic found zero visible INSERT revision triggers, while the revision row is present at 38 and all required tables are InnoDB. The SQL now locks and checks the revision row after data inserts: it accepts +248 if row triggers fire, advances the revision once if no trigger increment occurs, and rolls back on any partial/unexpected delta.

## Transaction behavior and limits

The revised phpMyAdmin SQL inserts missing official directory rows, then boreholes and layers, in one InnoDB transaction. It rolls back if directory rows are ambiguous or incomplete, if any borehole code/coordinate conflict exists, if expected row counts differ or the interpolation revision changes unexpectedly. It checks the actual revision delta rather than relying on visibility of trigger metadata. It uses a temporary stored procedure and requires `CREATE ROUTINE` and `DROP ROUTINE` privileges.

The revised SQL has not been run. The previous attempt was confirmed rolled back; no live database changes were made by this audit.

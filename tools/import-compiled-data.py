"""Build an idempotent SQL import for the standalone admin Compiled Data page.

Usage: python tools/import-compiled-data.py <workbook.xlsx> [output.sql]
Only Sheet3 and dp 1 are read. Python's standard library is sufficient.
"""

import hashlib
import json
import re
import sys
import xml.etree.ElementTree as ET
import zipfile
from collections import Counter
from pathlib import Path


MAIN = "http://schemas.openxmlformats.org/spreadsheetml/2006/main"
REL = "http://schemas.openxmlformats.org/officeDocument/2006/relationships"
PKG_REL = "http://schemas.openxmlformats.org/package/2006/relationships"
NS = {"m": MAIN}
SHEETS = {"Sheet3": {"municipality": "B", "barangay": "C", "borehole_id": "E", "latitude": "F", "longitude": "G", "depth_m": "H", "soil_classification": "I", "spt_n_value": "J", "bearing_capacity_kpa": "K", "foundation_condition": "L"},
          "dp 1": {"municipality": "B", "barangay": "C", "borehole_id": "D", "latitude": "E", "longitude": "F", "depth_m": "G", "soil_classification": "H", "spt_n_value": "I", "bearing_capacity_kpa": "J", "foundation_condition": "K"}}
FIELDS = tuple(next(iter(SHEETS.values())))
REQUIRED_HEADERS = {"municipality": "Municipality", "barangay": "Barangay", "borehole_id": "Borehole ID", "latitude": "Latitude", "longitude": "Longitude", "depth_m": "Depth (m)", "soil_classification": "Soil Classification", "spt_n_value": "SPT N-Value", "bearing_capacity_kpa": "SBC (kPa)", "foundation_condition": "Foundation Condition / Foundation Type"}
MISSING = {"", "null", "n/a", "na", "none", "-", "--"}
# Broad coordinate sanity envelope from Southern Leyte's official boundary extrema.
# This import-time check does not query or change any GIS source table or map data.
SOUTHERN_LEYTE_EXTENT = (9.8947, 10.6223, 124.7531, 125.2990)


def text_of(cell, shared):
    if cell.get("t") == "inlineStr":
        return "".join(t.text or "" for t in cell.iter(f"{{{MAIN}}}t"))
    value = cell.find("m:v", NS)
    if value is None or value.text is None:
        return ""
    if cell.get("t") == "s":
        return shared[int(value.text)]
    return value.text


def read_sheet(archive, path, shared):
    root = ET.fromstring(archive.read(path))
    rows = {}
    for row in root.findall(".//m:sheetData/m:row", NS):
        number = int(row.get("r"))
        rows[number] = {re.match(r"[A-Z]+", cell.get("r")).group(): text_of(cell, shared)
                        for cell in row.findall("m:c", NS)}
    merged = {}
    for merge in root.findall(".//m:mergeCell", NS):
        start, end = merge.get("ref").split(":")
        a = re.fullmatch(r"([A-Z]+)(\d+)", start)
        b = re.fullmatch(r"([A-Z]+)(\d+)", end)
        if not a or not b or a.group(1) != b.group(1):
            continue
        col, first, last = a.group(1), int(a.group(2)), int(b.group(2))
        value = rows.get(first, {}).get(col, "")
        for number in range(first + 1, last + 1):
            merged[number, col] = value
    return rows, merged


def present(value):
    return value.strip().casefold() not in MISSING


def numeric(value, *, minimum=None, maximum=None):
    try:
        number = float(value)
        return (number == number and abs(number) != float("inf")
                and (minimum is None or number > minimum)
                and (maximum is None or number <= maximum))
    except ValueError:
        return False


def valid_depth(value):
    if numeric(value, minimum=0):
        return True
    parts = re.fullmatch(r"\s*(\d+(?:\.\d+)?)\s*[-–]\s*(\d+(?:\.\d+)?)\s*", value)
    return bool(parts and float(parts.group(1)) > 0 and float(parts.group(2)) > float(parts.group(1)))


def records(rows, merged, columns):
    expected = {key: rows.get(1, {}).get(column, "").strip() for key, column in columns.items()}
    for key, header in REQUIRED_HEADERS.items():
        if expected[key].casefold() != header.casefold():
            raise ValueError(f"Unexpected worksheet heading at {columns[key]}1: {expected[key]!r}; expected {header!r}")
    location = {"municipality": "", "barangay": ""}
    coordinate_group = None
    coordinates = ("", "")
    rejection = Counter()
    accepted = []
    seen = set()
    for number in sorted(rows):
        if number == 1:
            continue
        row = rows[number]
        borehole = row.get(columns["borehole_id"], "").strip()
        depth = row.get(columns["depth_m"], "").strip()
        # Empty separators end a worksheet group, even when the next group reuses BH-1.
        if not borehole and not depth:
            location = {"municipality": "", "barangay": ""}
            coordinate_group = None
            continue
        values = {}
        for key, column in columns.items():
            values[key] = (row.get(column) or merged.get((number, column), "")).strip()
        if values["municipality"] and values["municipality"] != location["municipality"] and not values["barangay"]:
            location["barangay"] = ""
        for key in location:
            if values[key]:
                location[key] = values[key]
            else:
                values[key] = location[key]
        group = (values["municipality"], values["barangay"], borehole)
        if group != coordinate_group:
            coordinate_group = group
            coordinates = ("", "")
        lat, lon = values["latitude"], values["longitude"]
        if lat and lon:
            coordinates = (lat, lon)
        elif not lat and not lon:
            values["latitude"], values["longitude"] = coordinates
        missing = [key for key in FIELDS if not present(values[key])]
        if missing:
            rejection["missing " + ", ".join(missing)] += 1
            continue
        if not (numeric(values["latitude"], minimum=-90, maximum=90)
                and numeric(values["longitude"], minimum=-180, maximum=180)
                and valid_depth(values["depth_m"])
                and numeric(values["spt_n_value"], minimum=-1)
                and numeric(values["bearing_capacity_kpa"], minimum=0)):
            rejection["invalid numeric value"] += 1
            continue
        south, north, west, east = SOUTHERN_LEYTE_EXTENT
        if not (south <= float(values["latitude"]) <= north and west <= float(values["longitude"]) <= east):
            rejection["coordinate outside Southern Leyte extent"] += 1
            continue
        # Repeated workbook rows are kept once per sheet; source_row is provenance only.
        fingerprint = hashlib.sha256(json.dumps([values[key] for key in FIELDS], ensure_ascii=False).encode()).hexdigest()
        if fingerprint in seen:
            rejection["duplicate"] += 1
            continue
        seen.add(fingerprint)
        accepted.append((number, values, fingerprint))
    return accepted, rejection


def sql_value(value):
    return "'" + value.replace("\\", "\\\\").replace("'", "''").replace("\0", "") + "'"


def workbook_records(path):
    output = {}
    with zipfile.ZipFile(path) as archive:
        workbook = ET.fromstring(archive.read("xl/workbook.xml"))
        relationships = ET.fromstring(archive.read("xl/_rels/workbook.xml.rels"))
        targets = {item.get("Id"): item.get("Target") for item in relationships.findall(f"{{{PKG_REL}}}Relationship")}
        shared = []
        if "xl/sharedStrings.xml" in archive.namelist():
            strings = ET.fromstring(archive.read("xl/sharedStrings.xml"))
            shared = ["".join(t.text or "" for t in item.iter(f"{{{MAIN}}}t")) for item in strings]
        sheets = {item.get("name"): item.get(f"{{{REL}}}id") for item in workbook.findall(".//m:sheets/m:sheet", NS)}
        for name, columns in SHEETS.items():
            if name not in sheets:
                raise ValueError(f"Required worksheet {name!r} is missing")
            target = targets[sheets[name]].lstrip("/")
            if not target.startswith("xl/"):
                target = "xl/" + target
            rows, merged = read_sheet(archive, target, shared)
            output[name] = records(rows, merged, columns)
    return output


def main():
    if len(sys.argv) not in (2, 3):
        raise SystemExit(__doc__)
    source = Path(sys.argv[1])
    destination = Path(sys.argv[2]) if len(sys.argv) == 3 else Path(__file__).resolve().parents[1] / "database/compiled_data_import.sql"
    datasets = workbook_records(source)
    header = (Path(__file__).resolve().parents[1] / "database/compiled_data_schema.sql").read_text(encoding="utf-8")
    lines = [
        "-- Initializes or upgrades Compiled Data. Safe to rerun.\n",
        header,
        "\nSTART TRANSACTION;\n",
        "-- Seed only a fresh installation. Existing datasets may have intentional removals.\n",
        "SET @sbcis_seed_compiled = NOT EXISTS (SELECT 1 FROM compiled_data_sheets)\n"
        "    AND NOT EXISTS (SELECT 1 FROM compiled_data_records);\n",
    ]
    for sheet, (accepted, rejected) in datasets.items():
        print(f"{sheet}: {len(accepted)} complete unique rows; {sum(rejected.values())} excluded: {dict(rejected)}")
        for row_number, values, digest in accepted:
            columns = "sheet_name, source_row, " + ", ".join(FIELDS) + ", record_hash"
            literals = [sql_value(sheet), str(row_number)] + [sql_value(values[key]) for key in FIELDS] + [f"UNHEX('{digest}')"]
            lines.append(f"INSERT IGNORE INTO compiled_data_records ({columns}) "
                         f"SELECT {', '.join(literals)} WHERE @sbcis_seed_compiled;\n")
    lines.append(
        "\nINSERT IGNORE INTO compiled_data_sheets (sheet_key, sheet_label)\n"
        "VALUES ('Sheet3', 'Sheet3'), ('dp 1', 'DP1');\n\n"
        "INSERT IGNORE INTO compiled_data_sheets (sheet_key, sheet_label)\n"
        "SELECT DISTINCT r.sheet_name, r.sheet_name FROM compiled_data_records r\n"
        "WHERE r.sheet_name NOT IN ('Sheet3', 'dp 1')\n"
        "  AND NOT EXISTS (SELECT 1 FROM compiled_data_sheets s WHERE s.sheet_key = r.sheet_name);\n\n"
        "COMMIT;\n"
    )
    destination.write_text("".join(lines), encoding="utf-8")
    print(f"Wrote {destination}")


if __name__ == "__main__":
    main()

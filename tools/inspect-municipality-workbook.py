"""Read worksheet structure without modifying the source workbook."""

import json
import re
import sys
import zipfile
from collections import Counter
from xml.etree import ElementTree as ET

NS = {"m": "http://schemas.openxmlformats.org/spreadsheetml/2006/main",
      "r": "http://schemas.openxmlformats.org/officeDocument/2006/relationships",
      "p": "http://schemas.openxmlformats.org/package/2006/relationships"}


def cell_text(cell, strings):
    kind = cell.get("t")
    if kind == "inlineStr":
        return "".join(cell.itertext()).strip()
    value = cell.find("m:v", NS)
    if value is None:
        return ""
    return strings[int(value.text)] if kind == "s" else (value.text or "").strip()


def inspect(path, dump_path=None):
    with zipfile.ZipFile(path) as book:
        export = {}
        strings = []
        if "xl/sharedStrings.xml" in book.namelist():
            root = ET.fromstring(book.read("xl/sharedStrings.xml"))
            strings = ["".join(node.itertext()) for node in root.findall("m:si", NS)]
        wb = ET.fromstring(book.read("xl/workbook.xml"))
        rels = ET.fromstring(book.read("xl/_rels/workbook.xml.rels"))
        targets = {r.get("Id"): r.get("Target") for r in rels}
        for sheet in wb.findall("m:sheets/m:sheet", NS):
            name = sheet.get("name")
            target = targets[sheet.get("{%s}id" % NS["r"])]
            member = target.lstrip("/") if target.startswith("/") else "xl/" + target
            member = member.replace("xl/xl/", "xl/")
            root = ET.fromstring(book.read(member))
            rows = []
            for row in root.findall("m:sheetData/m:row", NS):
                values = {re.match(r"[A-Z]+", cell.get("r")).group(): cell_text(cell, strings)
                          for cell in row.findall("m:c", NS)}
                values = {key: value for key, value in values.items() if value}
                if values:
                    rows.append([int(row.get("r")), values])
            columns = Counter(k for _, values in rows for k in values)
            if dump_path:
                export[name] = {number: [values.get(chr(65 + index), "") for index in range(12)]
                                for number, values in rows}
            print(json.dumps({"sheet": name, "populated_rows": len(rows), "columns": columns,
                              "first_rows": rows[:12]}, ensure_ascii=False))
        if dump_path:
            with open(dump_path, "w", encoding="utf-8") as target:
                json.dump(export, target, ensure_ascii=False)


if __name__ == "__main__":
    inspect(sys.argv[1], sys.argv[2] if len(sys.argv) > 2 else None)

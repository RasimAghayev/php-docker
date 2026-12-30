#!/usr/bin/env python3
"""Coverage ratchet: fail when total line coverage in a Cobertura report is below the repo's floor.

Usage: coverage_floor.py <cobertura.xml> <floor-file>

The floor file holds one number: line coverage in percent with one decimal (for example 63.4).
The floor never goes down. When a change raises the total, raise the floor in the same pull request
to the new total rounded down to one decimal.
"""
import math
import os
import sys
import xml.etree.ElementTree as ET


def main(report: str, floor_file: str) -> int:
    root = ET.parse(report).getroot()
    valid = int(root.get("lines-valid", "0"))
    covered = int(root.get("lines-covered", "0"))
    if valid <= 0:
        print(f"::error::{report} has no executable lines; the report is empty or broken.")
        return 1
    total = covered / valid * 100
    with open(floor_file, encoding="utf-8") as handle:
        floor = float(handle.read().strip())

    line = f"Total line coverage {total:.2f}% ({covered}/{valid}); floor {floor:.1f}%"
    print(line)
    summary = os.environ.get("GITHUB_STEP_SUMMARY")
    if summary:
        with open(summary, "a", encoding="utf-8") as handle:
            handle.write(f"### Coverage ratchet\n{line}\n")

    # Compare in tenths of a percent, rounded down, so 63.49% does not pass a 63.5 floor.
    if math.floor(total * 10 + 1e-9) < round(floor * 10):
        print(f"::error::Total line coverage {total:.2f}% is below the floor {floor:.1f}% in {floor_file}.")
        return 1
    return 0


if __name__ == "__main__":
    if len(sys.argv) != 3:
        print(__doc__)
        sys.exit(2)
    sys.exit(main(sys.argv[1], sys.argv[2]))

#!/usr/bin/env python3
"""Fail closed on incomplete Pest mutation reports and distinguish real detections."""

import re
import sys
from pathlib import Path


def summarize(log):
    log = re.sub(r"\x1b\[[0-?]*[ -/]*[@-~]", "", log).replace("\r", "\n")
    generations = re.findall(r"^\s*(\d+) Mutations for (\d+) Files created\s*$", log, re.M)
    summaries = re.findall(r"^\s*Mutations:\s*([^\n]+)$", log, re.M)
    scores = re.findall(r"^\s*Score:\s*(\d+(?:\.\d+)?)%\s*$", log, re.M)
    if len(generations) != 1 or len(summaries) != 1 or len(scores) != 1:
        raise ValueError("Expected one complete mutation generation, summary and score")
    generated, files = map(int, generations[0])
    if generated <= 0 or files <= 0:
        raise ValueError("No mutations generated")
    counts = dict.fromkeys(("tested", "untested", "uncovered", "timeout", "pending"), 0)
    seen = set()
    for field in summaries[0].split(","):
        match = re.fullmatch(r"\s*(\d+) (tested|untested|uncovered|timeout|pending)\s*", field)
        if match is None or match[2] in seen:
            raise ValueError(f"Unknown or duplicate mutation count: {field}")
        counts[match[2]] = int(match[1])
        seen.add(match[2])
    if sum(counts.values()) != generated or counts["pending"]:
        raise ValueError("Incomplete mutation run")
    official = 100 * (counts["tested"] + counts["timeout"]) / generated
    if abs(official - float(scores[0])) > 0.005000001:
        raise ValueError("Reported Pest score does not match the mutation counts")
    return generated, files, counts


def main():
    generated, files, counts = summarize(Path(sys.argv[1]).read_text())
    print(f"Generated: {generated} mutations across {files} files")
    print(", ".join(f"{key}: {value}" for key, value in counts.items()))
    print(f"Detection rate (all generated mutations, timeouts excluded from numerator): {100 * counts['tested'] / generated:.2f}%")
    # Enforce the agreed threshold against exact counts, not the rounded
    # display score or Pest's timeout-inclusive score.
    if 100 * counts["tested"] < 90 * generated:
        raise SystemExit("Mutation detection rate below 90% (timeouts excluded)")


if __name__ == "__main__":
    main()

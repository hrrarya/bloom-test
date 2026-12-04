#!/usr/bin/env python3
"""Process survey responses into summary, follow-up tickets and SMS reminders.

Dry-run by default: prints what it would do and sends nothing.

Layout of this file, in order:
  1. log()             - collects data-quality notes (drops/changes/exclusions)
  2. parsing helpers   - raw CSV text -> dates, flags, scores, mobile numbers
  3. load_and_clean()  - read CSV, dedupe, normalise, validate, latest-per-client
  4. build_summary()   - per-partner NPS/CSAT summary rows
  5. build_tickets()   - follow-up tickets for low NPS / low CSAT responses
  6. build_sms_list()  - clients eligible for an SMS reminder
  7. render_report()   - turns the collected log into the markdown report
  8. write_csv()       - tiny CSV writer used by main()
  9. main()            - argument parsing, wiring, writing outputs, printing
"""

import argparse
import csv
import re
import sys
from datetime import date, datetime, timedelta
from pathlib import Path

DEFAULT_TODAY = date(2026, 12, 1)

MOBILE_RE = re.compile(r"^(?:\+61|61|0)4\d{8}$")

SUMMARY_COLUMNS = ["support_partner", "responses", "nps", "csat_pct"]
TICKET_COLUMNS = [
    "response_id", "client_id", "client_name", "region",
    "support_partner", "nps_score", "csat_score", "reason", "comment",
]
SMS_COLUMNS = ["client_id", "client_name", "mobile"]


# ---------------------------------------------------------------------------
# 1. Data-quality log: every row dropped, changed or excluded gets an entry.
#    It is a plain list of (category, response_id, client_id, field, detail).
# ---------------------------------------------------------------------------

dq_log = []


def log(row, category, field, detail):
    dq_log.append((category, row.get("response_id", "?"),
                   row.get("client_id", "?"), field, detail))


def render_report():
    """Render the log as markdown, grouped by category."""
    lines = ["# Data Quality Report", ""]
    grouped = {}
    for entry in dq_log:
        grouped.setdefault(entry[0], []).append(entry)
    for category, entries in grouped.items():
        lines.append(f"## {category}")
        lines.append("")
        for _, rid, cid, field, detail in entries:
            lines.append(f"- `{rid}` (client `{cid}`) — {field}: {detail}")
        lines.append("")
    if len(lines) == 2:
        lines.append("No data quality issues found.")
    lines.append("")
    lines.append(f"Total entries: {len(dq_log)}")
    return "\n".join(lines)


# ---------------------------------------------------------------------------
# 2. Parsing helpers: turn raw CSV text into usable values.
#    Convention: blank -> None, bad -> "unparseable"/"invalid", else the value.
# ---------------------------------------------------------------------------

def parse_date(raw):
    """Accept YYYY-MM-DD, YYYY/MM/DD or DD/MM/YYYY."""
    text = (raw or "").strip()
    if not text:
        return None
    for fmt in ("%Y-%m-%d", "%Y/%m/%d", "%d/%m/%Y"):
        try:
            return datetime.strptime(text, fmt).date()
        except ValueError:
            pass
    return "unparseable"


def is_opted_out(raw):
    """Y/yes/true/1 (any case) means opted out; anything else does not."""
    return (raw or "").strip().lower() in {"y", "yes", "true", "1"}


def parse_nps(raw):
    """NPS must be an integer 0-10."""
    text = (raw or "").strip()
    if not text:
        return None
    try:
        value = int(text)
    except ValueError:
        return "invalid"
    return value if 0 <= value <= 10 else "invalid"


def parse_csat(raw):
    """CSAT must be 1-5; a decimal like '4.0' is accepted and stored as 4."""
    text = (raw or "").strip()
    if not text:
        return None
    try:
        value = float(text)
    except ValueError:
        return "invalid"
    return int(value) if 1 <= value <= 5 else "invalid"


def normalize_mobile(raw):
    """Return (E.164 number, None) for a valid AU mobile, or (None, reason)."""
    digits = re.sub(r"\s+", "", (raw or "").strip())
    if not digits:
        return None, "empty"
    if MOBILE_RE.match(digits):
        return "+61" + digits[-9:], None
    return None, f"invalid number '{raw.strip()}'"


def format_mobile(e164):
    """+61491576398 -> '+61 491 576 398' for the SMS list."""
    return f"+61 {e164[3:6]} {e164[6:9]} {e164[9:]}"


def response_key(row):
    """Sort key for 'latest wins': survey date, then higher response_id."""
    sent = row["_sent"] if isinstance(row["_sent"], date) else date.min
    try:
        seq = int(row["response_id"][1:])
    except (ValueError, IndexError):
        seq = 0
    return sent, seq


# ---------------------------------------------------------------------------
# 3. Load and clean: read the CSV, drop duplicates, normalise names,
#    validate values (logging problems, not crashing), and keep only each
#    client's latest response.
# ---------------------------------------------------------------------------

def load_and_clean(csv_path):
    with open(csv_path, newline="", encoding="utf-8") as fh:
        reader = csv.DictReader(fh)
        fieldnames = reader.fieldnames
        rows = list(reader)

    kept, seen = [], set()
    for row in rows:
        # Drop rows identical to an earlier row in every column.
        key = tuple((row.get(col) or "").strip() for col in fieldnames)
        if key in seen:
            log(row, "dropped", "duplicate row",
                "exact duplicate of an earlier row")
            continue
        seen.add(key)

        # Normalise support_partner / region so grouping works
        # ('PRIYA NAIR' -> 'Priya Nair'); log each change.
        for field in ("support_partner", "region"):
            old = row.get(field) or ""
            new = re.sub(r"\s+", " ", old).strip().title()
            if new != old:
                row[field] = new
                log(row, "changed", field, f"'{old}' -> '{new}' (normalised)")

        # Pre-parse everything the later stages need.
        row["_sent"] = parse_date(row.get("survey_sent_date"))
        row["_last_sms"] = parse_date(row.get("last_sms_sent_date"))
        row["_completed"] = (row.get("survey_completed") or "").strip().upper() == "Y"
        row["_opted_out"] = is_opted_out(row.get("sms_opt_out"))
        row["_nps"] = parse_nps(row.get("nps_score"))
        row["_csat"] = parse_csat(row.get("csat_score"))
        row["_mobile"], row["_mobile_error"] = normalize_mobile(row.get("mobile"))

        # Log invalid dates (row is kept, just not usable for that field).
        if row["_sent"] == "unparseable":
            log(row, "invalid value", "survey_sent_date",
                f"unparseable date '{row.get('survey_sent_date')}'")
        if row["_last_sms"] == "unparseable":
            log(row, "invalid value", "last_sms_sent_date",
                f"unparseable date '{row.get('last_sms_sent_date')}'")

        # Completed surveys must have valid NPS/CSAT scores.
        if row["_completed"]:
            if row["_nps"] is None:
                log(row, "invalid value", "nps_score",
                    "missing on a completed survey")
            elif row["_nps"] == "invalid":
                log(row, "invalid value", "nps_score",
                    f"'{(row.get('nps_score') or '').strip()}' is outside 0-10")
            csat_raw = (row.get("csat_score") or "").strip()
            if row["_csat"] is None:
                log(row, "invalid value", "csat_score",
                    "missing on a completed survey")
            elif row["_csat"] == "invalid":
                log(row, "invalid value", "csat_score",
                    f"'{csat_raw}' is outside 1-5")
            elif "." in csat_raw:
                log(row, "changed", "csat_score",
                    f"'{csat_raw}' -> '{row['_csat']}' (whole number)")

        kept.append(row)

    # One response per client: the latest survey_sent_date wins
    # (ties broken by the higher response_id).
    by_client = {}
    for row in kept:
        current = by_client.get(row["client_id"])
        if current is None or response_key(row) >= response_key(current):
            if current is not None:
                log(current, "dropped", "superseded response",
                    f"client {row['client_id']} responded more than once; "
                    f"kept {row['response_id']} (latest survey_sent_date)")
            by_client[row["client_id"]] = row
    return list(by_client.values())


# ---------------------------------------------------------------------------
# 4. Summary: per support_partner - response count, NPS, CSAT % (4-5 share),
#    plus an OVERALL row. Invalid scores are excluded from the metrics only.
# ---------------------------------------------------------------------------

def build_summary(records):
    def stats(group):
        nps_scores = [r["_nps"] for r in group if isinstance(r["_nps"], int)]
        csat_scores = [r["_csat"] for r in group if isinstance(r["_csat"], int)]
        nps = csat_pct = ""
        if nps_scores:
            promoters = sum(1 for s in nps_scores if s >= 9)
            detractors = sum(1 for s in nps_scores if s <= 6)
            nps = round(100 * promoters / len(nps_scores)
                        - 100 * detractors / len(nps_scores), 1)
        if csat_scores:
            csat_pct = round(
                100 * sum(1 for s in csat_scores if s >= 4)
                / len(csat_scores), 1)
        return len(group), nps, csat_pct

    partners = {}
    for record in records:
        partners.setdefault(record["support_partner"], []).append(record)

    rows = []
    for partner in sorted(partners):
        rows.append([partner, *stats(partners[partner])])
    rows.append(["OVERALL", *stats(records)])
    return rows


# ---------------------------------------------------------------------------
# 5. Tickets: one ticket per response with NPS 0-6 and/or CSAT 1-2.
# ---------------------------------------------------------------------------

def build_tickets(records):
    tickets = []
    for record in sorted(records, key=lambda r: r["client_id"]):
        nps = record["_nps"] if isinstance(record["_nps"], int) else None
        csat = record["_csat"] if isinstance(record["_csat"], int) else None
        low_nps = nps is not None and nps <= 6
        low_csat = csat is not None and csat <= 2
        if not (low_nps or low_csat):
            continue
        reason = ("low_nps_and_csat" if low_nps and low_csat
                  else "low_nps" if low_nps else "low_csat")
        tickets.append([
            record["response_id"], record["client_id"],
            record["client_name"], record["region"],
            record["support_partner"],
            nps if nps is not None else "",
            csat if csat is not None else "",
            reason, (record.get("comment") or "").strip(),
        ])
    return tickets


# ---------------------------------------------------------------------------
# 6. SMS list: clients eligible for a reminder. All conditions must hold:
#    not completed, not opted out, valid AU mobile, no SMS in the last 7
#    days, survey sent at least 3 days ago.
# ---------------------------------------------------------------------------

def build_sms_list(records, today):
    sms_cutoff = today - timedelta(days=7)   # last SMS must be older than this
    sent_cutoff = today - timedelta(days=3)  # survey must be older than this
    entries = []
    for record in sorted(records, key=lambda r: r["client_id"]):
        reasons = []
        if record["_completed"]:
            reasons.append("survey already completed")
        if record["_opted_out"]:
            reasons.append(
                f"opted out (sms_opt_out="
                f"'{(record.get('sms_opt_out') or '').strip()}')")
        if record["_mobile"] is None:
            reasons.append(f"no valid AU mobile: {record['_mobile_error']}")
        sent, last_sms = record["_sent"], record["_last_sms"]
        if last_sms == "unparseable":
            reasons.append("last_sms_sent_date unparseable")
        elif isinstance(last_sms, date) and last_sms > sms_cutoff:
            reasons.append(f"SMS sent {last_sms.isoformat()} (within 7 days)")
        if sent == "unparseable":
            reasons.append("survey_sent_date unparseable")
        elif not isinstance(sent, date):
            reasons.append("survey_sent_date missing")
        elif sent > sent_cutoff:
            reasons.append(
                f"survey sent {sent.isoformat()} (less than 3 days ago)")

        if reasons:
            log(record, "excluded from SMS", "eligibility", "; ".join(reasons))
            continue
        entries.append([record["client_id"], record["client_name"],
                        format_mobile(record["_mobile"])])
    return entries


# ---------------------------------------------------------------------------
# 7/8. Tiny CSV writer used by main().
# ---------------------------------------------------------------------------

def write_csv(path, columns, rows):
    with open(path, "w", newline="", encoding="utf-8") as fh:
        writer = csv.writer(fh)
        writer.writerow(columns)
        writer.writerows(rows)


# ---------------------------------------------------------------------------
# 9. main(): parse arguments, run the pipeline, write outputs, print report.
# ---------------------------------------------------------------------------

def main(argv=None):
    parser = argparse.ArgumentParser(
        description="Summarise survey responses, raise follow-up tickets "
                    "and list SMS reminders. Dry-run by default.")
    parser.add_argument("--input", default="survey_responses.csv",
                        help="input CSV path (default: survey_responses.csv)")
    parser.add_argument("--outdir", default="output",
                        help="output directory (default: output)")
    parser.add_argument("--today", default=DEFAULT_TODAY.isoformat(),
                        help="treated-as-today date, YYYY-MM-DD")
    parser.add_argument("--send", action="store_true",
                        help="record the SMS dispatch log (simulation only; "
                             "no provider is contacted)")
    args = parser.parse_args(argv)

    # Paths are relative to this script's directory, not the cwd.
    base = Path(__file__).resolve().parent
    csv_path = Path(args.input)
    outdir = Path(args.outdir)
    outdir.mkdir(parents=True, exist_ok=True)

    try:
        today = date.fromisoformat(args.today)
    except ValueError:
        parser.error("--today must be YYYY-MM-DD")

    with open(csv_path, newline="", encoding="utf-8") as fh:
        raw_count = sum(1 for _ in csv.DictReader(fh))

    # print(f"Processing {raw_count} raw rows from {csv_path} ")

    records = load_and_clean(csv_path)
    summary = build_summary(records)
    tickets = build_tickets(records)
    sms_entries = build_sms_list(records, today)

    write_csv(outdir / "summary.csv", SUMMARY_COLUMNS, summary)
    write_csv(outdir / "tickets.csv", TICKET_COLUMNS, tickets)
    write_csv(outdir / "sms_list.csv", SMS_COLUMNS, sms_entries)
    (outdir / "data_quality_report.md").write_text(
        render_report() + "\n", encoding="utf-8")

    print(f"Kept {len(records)} unique client responses "
          f"from {raw_count} raw rows.")
    print(f"Wrote {outdir / 'summary.csv'} "
          f"({len(summary) - 1} partners + OVERALL)")
    print(f"Wrote {outdir / 'tickets.csv'} ({len(tickets)} tickets)")
    print(f"Wrote {outdir / 'sms_list.csv'} ({len(sms_entries)} recipients)")
    print()
    print(render_report())
    print()
    if args.send:
        write_csv(outdir / "sms_dispatch_log.csv",
                  ["client_id", "client_name", "mobile", "status"],
                  [[cid, name, mobile, "would-send (simulation, no provider)"]
                   for cid, name, mobile in sms_entries])
        print(f"--send: wrote {outdir / 'sms_dispatch_log.csv'} "
              f"(SIMULATION ONLY — no SMS provider was contacted)")
    else:
        print("DRY RUN — no SMS dispatch log written. "
              f"Would send to {len(sms_entries)} clients; "
              "pass --send to record the simulated dispatch log.")
    return 0


if __name__ == "__main__":
    sys.exit(main())

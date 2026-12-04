# Survey Response Processor

Reads `survey_responses.csv` and produces three outputs plus a data-quality
report. Treats 1 December 2026 as "today".

## How to run

```bash
python3 survey.py              # dry run (default)
python3 survey.py --send       # also writes the simulated SMS dispatch log
```

Optional flags:

| Flag | Default | Purpose |
|---|---|---|
| `--input` | `survey_responses.csv` | Input CSV path |
| `--outdir` | `output/` | Where outputs are written |
| `--today` | `2026-12-01` | Treated-as-today date, `YYYY-MM-DD` |
| `--send` | off | Records the SMS dispatch log |

**Dry-run is the default.** The script prints what it would do and sends
nothing. `--send` still does **not** contact any SMS provider — it only writes
`output/sms_dispatch_log.csv` recording what would have been sent. There is no
provider integration at all.

Requires Python 3.7+, standard library only.

## Outputs

- `output/summary.csv` — responses, NPS and CSAT % (scores 4–5) per support
  partner, plus an `OVERALL` row.
- `output/tickets.csv` — one row per response needing a follow-up ticket
  (NPS 0–6 or CSAT 1–2) with the reason and the client's comment.
- `output/sms_list.csv` — clients eligible for a reminder: not completed,
  not opted out, valid AU mobile, no SMS in the last 7 days, survey sent at
  least 3 days ago.
- `output/data_quality_report.md` — every row dropped, changed or excluded,
  and why (also printed to the console).

## Business rules

1. Each client is counted once; their **latest** response (by
   `survey_sent_date`) wins.
2. NPS: promoters 9–10, detractors 0–6; NPS = %promoters − %detractors.
   CSAT % = share of valid CSAT scores that are 4–5.
3. Follow-up ticket if NPS 0–6 or CSAT 1–2.
4. SMS reminder only if all five conditions hold (see `sms_list.csv` above).

## Assumptions

- **Duplicate handling**: identical rows (same `response_id` and content) are
  exact duplicates and the later copy is dropped. Where a client genuinely
  responded twice with different content, the latest `survey_sent_date` wins;
  ties break on the higher `response_id`.
- **Date formats**: `YYYY-MM-DD`, `YYYY/MM/DD` and `DD/MM/YYYY` are all
  accepted (e.g. `31/10/2026` is 31 October).
- **Opt-out flags**: `Y`, `y`, `yes`, `Yes`, `TRUE`, `true` and `1` all mean
  opted out; blank or `N` means not opted out.
- **Invalid NPS/CSAT** (`11`, `N/A`, blank on a completed survey) are excluded
  from that metric only — e.g. a completed survey with `N/A` NPS but CSAT 2
  still raises a CSAT ticket.
- **Mobiles are never fixed or guessed** (per product decision). A number is
  valid only as `04XXXXXXXX`, `+614XXXXXXXX` or `614XXXXXXXX` after removing
  spaces. 9-digit numbers missing the leading 0 (e.g. `491576398`), landlines
  and partial numbers are excluded from SMS and logged in the report.
- **Client identity**: everything keys on `client_id`. Mobile numbers are
  shared by different clients in this dataset, so they are never used as an
  identity.
- **Names**: `support_partner` and `region` are trimmed and title-cased
  (`PRIYA NAIR` → `Priya Nair`, ` Grace Liu` → `Grace Liu`) so partners group
  correctly in the summary; each change is logged.
- `csat_score` values like `4.0` are accepted and stored as `4`.

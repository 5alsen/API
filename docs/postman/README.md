# 5alsen Postman Collection

## Prerequisites

- Backend running at http://localhost:8000
- Database seeded with at least one admin + housing
- Environment values `admin_username` and `admin_password` match the seeded admin (`admin` / `password` by default)

## Import

1. Import `5alsen.postman_collection.json`.
2. Import `5alsen.postman_environment.json` and select "5alsen Local".

## Run

Run `00 — Setup` first (folders must be in order — Postman Runner respects collection order).

Or run the full collection with Newman:

```bash
newman run 5alsen.postman_collection.json -e 5alsen.postman_environment.json --delay-request 1100
```

The API limiter allows 60 requests per minute. `--delay-request 100` is only safe for a short folder. A full run needs about one second between requests, or later calls return `429`.

## What it tests

- Every endpoint responds with the shared envelope.
- Every success has `data`, every error has `code` + `sub_code`.
- Arabic messages by default.
- `99 — Error Examples` covers every known `sub_code`.
- Response time < 1s per request.

## Notes

- `00 — Setup` creates محمد، علي، and محمود, categories بقالة / مشروبات / حلويات, and renames the seeded admin to أحمد. Usernames include a `run_suffix` so setup can be repeated.
- `01 — Auth` logout revokes the token, then the test script logs in again so the following folders stay authenticated.
- `06 — Purchases (Confirm + Cancel)` is scenario A (300.00). It cancels the purchase, so debt from that purchase is no longer outstanding.
- `07 — Settlements` confirms its own 100.00 purchase (محمود owes أحمد) before the partial settlement, confirm, second settlement, and both cancels.
- `10 — Activity Logs` lists `purchase.created` rows, then loads one by id. The caller must be an admin.
- Some `sub_code` values cannot be produced with one seeded housing (`housing_required`, `invalid_member`, `inactive_member`, `cross_housing_member`, `item_total_mismatch`, `total_mismatch`, `payment_exceeds_total`). They are still named in `99 — Error Examples`. `payment_exceeds_total` is not returned; overpayment is `payments_mismatch`.

## Troubleshooting

- 401 errors → re-run `00 — Setup` (token expired).
- 403 → check `X-Housing-Id` is set.
- 429 → rate limit hit; add delay or re-run later.

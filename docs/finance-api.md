# Finance API

عقد المسارات للواجهة الأمامية: [docs/modules/finance/README.md](modules/finance/README.md). هذا الملف يبقى مرجع حساب الأرصدة والديون.

Read-only balances, debts, and member profiles. Every balance is computed from confirmed purchases. Outstanding debt is the original allocation minus confirmed settlements. Settlements are written by the settlements API. This document covers the read models.

Draft and cancelled purchases contribute nothing. `purchase_debt_allocations` rows for a cancelled purchase stay in the database as an audit trail and are excluded by joining `purchases.status = confirmed`.

## Data flow

```text
confirmed purchases
        |
        +-- purchase_payments ----------------> total paid
        +-- purchase_item_participants ------> total consumed
        +-- purchase_debt_allocations -------> original pairwise debts
        +-- settlements (status = confirmed) -> subtracted from that direction
                    |
                    v
        balances (paid - consumed) and outstanding debts
```

`DebtCalculationService::confirmedSettlementsForHousing()` reads `settlements` where `status = confirmed`, grouped by `from_member_id`, `to_member_id`. Pending and cancelled rows are ignored, so cancelling a confirmed settlement restores the debt without deleting the row.

Outstanding for a pair is `max(0, original allocation − confirmed settlements in that direction)`. If a purchase is cancelled after a settlement, the allocation drops out and the settlement can exceed what remains. The read clamps that pair to `0.00` and writes a warning outside production. It does not fail the request. Reverse directions are not netted.

## Two balance endpoints

`GET /finance/balances` is the fast snapshot. The balance service runs three queries: paid, consumed, and the housing's members. Each row is `member_id`, `display_name`, `total_paid`, `total_consumed`, and `net_balance`.

`GET /finance/member-balances` is the richer list. It runs those same three queries, then one debt query, and adds `total_receivables` and `total_payables` for each member. Those two totals are outstanding debts after confirmed settlements. The snapshot endpoint does not include them.

## What counts

| Source | Counts when | Contributes |
|---|---|---|
| `purchase_payments` | parent purchase is confirmed | total paid |
| `purchase_item_participants` | parent purchase is confirmed | total consumed |
| `purchase_debt_allocations` | parent purchase is confirmed | original pairwise debt |
| `settlements` | `status = confirmed` | reduction of that direction's debt |

A member with no confirmed activity is still listed. Paid, consumed, and net are `"0.00"`.

Money values are strings with exactly two decimal places. A net can be negative (`"-33.33"`). Amounts on a debt row are always positive.

## Invariants

For a housing, over the purchases included in the figure:

1. `total_expenses = total_contributions = total_consumption`
2. `total_receivables = total_payables`. Both are the sum of outstanding pairwise debts, so they are equal because every debt has a debtor and a creditor.
3. The sum of member nets is `"0.00"`. Nets come from confirmed purchases only and are not changed by settlements. Receivables minus payables on the debt list is also `"0.00"`.

Outside production, a broken overview throws. The response is HTTP 500 `SERVER_ERROR`.

## Date filters

`from` and `to` are `Y-m-d`. Both are optional. `from` must be on or before `to`. The range is inclusive.

Purchase figures (`total_expenses`, contributions, consumption) use `purchases.purchased_at`. `total_confirmed_settlements` uses `settlements.paid_at` when `from` or `to` is set. `total_receivables` and `total_payables` are the current outstanding snapshot and ignore that range. Balance and debt list endpoints stay all-time. Member transaction history uses `purchased_at` for purchases and `paid_at` for settlements.

## What each endpoint reports

| Concept | `/overview` | `/debts` | `/balances` | `/profile` |
|---|---|---|---|---|
| Historical net | not shown | — | `net_balance` | `net_balance` |
| Outstanding receivable | `total_receivables` | sum of `amount` | — | `total_receivables` |
| Outstanding payable | `total_payables` | sum of `amount` | — | `total_payables` |

`/member-balances` adds the profile-style outstanding totals onto the balance snapshot. `/reports/overview` `finance` uses the same outstanding snapshot as `/finance/overview`.

## Authentication

Every route requires `auth:sanctum` and an active user. The caller must have an active membership in the current housing. Any active member can read every member's figures in that housing. A member id from another housing is HTTP 404.

## `GET /api/v1/finance/overview`

Query: `from`, `to`.

```json
{
  "success": true,
  "message": "Overview retrieved.",
  "data": {
    "confirmed_purchase_count": 1,
    "total_expenses": "300.00",
    "total_contributions": "300.00",
    "total_consumption": "300.00",
    "total_receivables": "33.33",
    "total_payables": "33.33",
    "active_member_count": 4,
    "total_confirmed_settlements": "0.00"
  },
  "meta": null,
  "errors": null
}
```

`total_receivables` and `total_payables` reflect outstanding pairwise debts after confirmed settlements. They equal each other at all times, because every debt has a debtor and a creditor. Net balance (the sum of member nets) remains `0.00` and is unaffected by settlements. A date filter does not change these two totals. `total_confirmed_settlements` is the sum of confirmed settlement amounts, filtered by `paid_at` when `from` or `to` is set.

## `GET /api/v1/finance/balances`

No filters. Ordered by member id ascending. Not paginated.

```json
{
  "member_id": 4,
  "display_name": "Mahmoud",
  "total_paid": "0.00",
  "total_consumed": "33.33",
  "net_balance": "-33.33"
}
```

`net_balance` is paid minus consumed.

## `GET /api/v1/finance/member-balances`

Same rows as `/finance/balances`, plus the debt totals for each member:

```json
{
  "member_id": 4,
  "display_name": "Mahmoud",
  "total_paid": "0.00",
  "total_consumed": "33.33",
  "net_balance": "-33.33",
  "total_receivables": "0.00",
  "total_payables": "33.33"
}
```

## `GET /api/v1/finance/debts`

Optional query:

| Param | Rule |
|---|---|
| `debtor_id` | member in the current housing |
| `creditor_id` | member in the current housing |
| `min_amount` | number ≥ 0; keeps debts greater than or equal to this amount |
| `per_page` | default 20, maximum 100 |
| `page` | page number |

Rows are ordered by debtor id, then creditor id. Each row embeds both members. The amount is the outstanding obligation, which equals the original allocation while no settlements exist.

```json
{
  "success": true,
  "message": "Debts retrieved.",
  "data": [
    {
      "debtor": { "id": 4, "display_name": "Mahmoud" },
      "creditor": { "id": 1, "display_name": "Ahmed" },
      "amount": "16.66"
    }
  ],
  "meta": {
    "current_page": 1,
    "per_page": 20,
    "total": 2,
    "last_page": 1,
    "from": 1,
    "to": 2
  },
  "errors": null
}
```

A fully settled pair is omitted. If confirmed settlements exceed the remaining allocation, the pair is omitted as well and a warning is logged outside production.

## `GET /api/v1/members/{member}/financial-profile`

```json
{
  "member_id": 4,
  "display_name": "Mahmoud",
  "status": "active",
  "role": "member",
  "total_paid": "0.00",
  "total_consumed": "33.33",
  "net_balance": "-33.33",
  "total_receivables": "0.00",
  "total_payables": "33.33",
  "total_settlements_paid": "0.00",
  "total_settlements_received": "0.00",
  "receivables_from": [],
  "payables_to": [
    {
      "counterparty": { "id": 1, "display_name": "Ahmed" },
      "amount": "16.66",
      "direction": "payable"
    }
  ]
}
```

`total_receivables` and `total_payables` are outstanding after confirmed settlements. `total_settlements_paid` and `total_settlements_received` are informational sums of confirmed settlements. They do not change `net_balance`.

`direction` is `receivable` when the counterparty owes this member, and `payable` when this member owes the counterparty. Amounts are positive.

## `GET /api/v1/members/{member}/transactions`

Optional query: `type` (`contribution`, `consumption`, or `settlement`), `from`, `to`, `per_page`, `page`.

The list is the member's confirmed payments, confirmed item shares, and confirmed settlements, merged and ordered by date descending, then paginated. `type=settlement` returns both directions. Purchase rows use `purchased_at`. Settlement rows use `paid_at`.

```json
{ "type": "contribution", "purchase_id": 5, "purchase_title": "Friday", "amount": "100.00", "date": "2026-12-01T10:00:00+00:00" }
```

```json
{ "type": "consumption", "purchase_id": 5, "item_id": 3, "product_name": "Sweets", "amount": "33.33", "date": "2026-12-01T10:00:00+00:00" }
```

```json
{ "type": "settlement_paid", "settlement_id": 2, "counterparty": { "id": 1, "display_name": "Ahmed" }, "amount": "16.66", "date": "2026-12-01T10:00:00+00:00" }
```

```json
{ "type": "settlement_received", "settlement_id": 2, "counterparty": { "id": 4, "display_name": "Mahmoud" }, "amount": "16.66", "date": "2026-12-01T10:00:00+00:00" }
```

## `GET /api/v1/members/{member}/debts`

```json
{
  "receivables_from": [],
  "payables_to": [
    {
      "counterparty": { "id": 1, "display_name": "Ahmed" },
      "amount": "16.66",
      "direction": "payable"
    }
  ]
}
```

## Performance check

The default suite skips the seeded timing test. Run it with:

```text
php artisan test --group=performance
```

That seeds 500 confirmed purchases, about 2500 items, and 500 payments, then checks overview, balances, debts, and one financial profile.

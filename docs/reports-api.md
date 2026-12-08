# Reports API

Read-only spending reports. Every money total uses confirmed purchases unless an expense status filter says otherwise. Draft and cancelled purchases are excluded from expenses, categories, members, and time series. Settlements are not spending. They appear only in the overview finance block.

Any active member of the housing can read every report. An admin sees the same numbers as a member.

Money and percentages are strings with two decimal places.

## Semantics

| Number | Meaning |
|---|---|
| `total_expenses` | Sum of `purchases.total_amount` for confirmed purchases in the period |
| `total_receivables` / `total_payables` | Sum of outstanding pairwise debts. Current snapshot, not filtered by the period. The two are always equal |
| `total_confirmed_settlements` | Sum of confirmed settlement amounts. On this overview it is also a snapshot, not filtered by `paid_at` |
| `net_balance` | Paid minus consumed from confirmed purchases only. Settlements do not change it |
| Category `amount` | Sum of `purchase_items.total_price` for confirmed purchases in the period |
| Category `percentage` | Share of the category total, two decimals, largest remainder |

Largest remainder: each share is floored to 0.01%. Leftover units go to the largest remainders. Equal remainders go to the smaller category id first. The percentages of a non-empty result sum to `100.00`.

Top contributor and top consumer are the largest positive amounts. Ties go to the smaller member id. A member with `0.00` is not a leader. The same tie rule orders category rows when amounts match: larger amount first, then smaller category id.

`/finance/overview` date-filters `total_confirmed_settlements` by `paid_at`. `/reports/overview` `finance` does not. Both use the same outstanding snapshot for receivables and payables.

## Date window

`from` and `to` are `Y-m-d`. `from` must be on or before `to`.

Overview, expenses, categories, and members default to all time. `period.from` and `period.to` are `null` when that side is open. If only `from` is sent, the end is today. If only `to` is sent, there is no start.

Daily, weekly, and monthly default to the last 30 days: today and the 29 days before it. A lone `from` still runs through today. A lone `to` starts at the earliest confirmed purchase in that housing on or before `to`.

Time series include every day, ISO week, or month in the window. Empty buckets are `"0.00"` with `purchase_count` 0. Weeks start on Monday and are labeled with that Monday (`2026-11-30`). Months are `YYYY-MM`. A week or month is included when the window overlaps it, so the first Monday can fall before `from`.

Expense buckets (`by_month`, `by_week`, `by_day`) list only periods that have included spending. They do not fill gaps.

## `GET /api/v1/reports/overview`

```json
{
  "period": { "from": null, "to": null },
  "purchases": {
    "count": 1,
    "total_expenses": "300.00",
    "average_per_purchase": "300.00"
  },
  "members": {
    "active_count": 4,
    "top_contributor": { "id": 2, "display_name": "Mohamed", "amount": "150.00" },
    "top_consumer": { "id": 2, "display_name": "Mohamed", "amount": "133.33" },
    "average_consumption_per_member": "75.00"
  },
  "categories": {
    "total_categories_used": 1,
    "top_category": { "id": 1, "name": "Meals", "amount": "300.00", "percentage": "100.00" }
  },
  "finance": {
    "total_receivables": "33.33",
    "total_payables": "33.33",
    "total_confirmed_settlements": "0.00"
  }
}
```

Averages use half-away-from-zero to two decimals. Average consumption divides confirmed expenses by the active member count. Confirmed expenses equal confirmed consumption.

Scenario A uses one category, Meals. The item names Meal, Drinks, and Sweets are products, not categories.

## `GET /api/v1/reports/expenses`

Query: `from`, `to`, `group` (`month` default, or `week`, `day`), `status` (`confirmed` default, or `draft`, `all`).

`total` and the buckets follow `status`. `cancelled` is never included in the money, including when `status=all` (`all` means draft plus confirmed). `by_status` still counts draft, confirmed, and cancelled purchases in the window.

```json
{
  "period": { "from": null, "to": null },
  "total": "300.00",
  "by_status": { "draft_count": 0, "confirmed_count": 1, "cancelled_count": 0 },
  "grouping": "month",
  "by_month": [{ "month": "2026-12", "amount": "300.00" }]
}
```

`group=week` returns `by_week` with a Monday `week`. `group=day` returns `by_day`.

## `GET /api/v1/reports/categories`

Confirmed item totals, sorted by amount descending. A category with no confirmed items in the window is omitted. An inactive category remains when it was used. `purchase_count` is distinct confirmed purchases. `item_count` is item rows.

## `GET /api/v1/reports/members`

Every housing member, including members with no activity in the window. Sorted by `total_paid` descending, then member id ascending. `purchase_count_as_payer` counts distinct confirmed purchases they paid toward. `item_count_as_consumer` counts participant rows.

## `GET /api/v1/reports/daily`

## `GET /api/v1/reports/weekly`

## `GET /api/v1/reports/monthly`

```json
{
  "period": { "from": "2026-10-01", "to": "2026-12-31" },
  "grouping": "month",
  "series": [
    { "date": "2026-10", "amount": "0.00", "purchase_count": 0 },
    { "date": "2026-11", "amount": "0.00", "purchase_count": 0 },
    { "date": "2026-12", "amount": "300.00", "purchase_count": 1 }
  ]
}
```

## Queries

Each endpoint stays within 8 queries for an authenticated test request, including housing resolution. The performance group (`php artisan test --group=performance`) also checks that 500 confirmed purchases stay under 300ms.

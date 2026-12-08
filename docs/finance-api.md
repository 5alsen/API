# Finance API

Read-only balances, debts, and member profiles. Every figure is computed from confirmed purchases. Nothing in this phase writes a balance, a debt, or a settlement.

Draft and cancelled purchases contribute nothing. `purchase_debt_allocations` rows for a cancelled purchase stay in the database as an audit trail and are excluded by joining `purchases.status = confirmed`.

## Data flow

```text
confirmed purchases
        |
        +-- purchase_payments ----------------> total paid
        +-- purchase_item_participants ------> total consumed
        +-- purchase_debt_allocations -------> original pairwise debts
        |
        +-- settlements (Phase 4, none yet) -> subtracted from pairwise debts
                    |
                    v
        balances (paid - consumed) and outstanding debts
```

Outstanding debt in this phase is the original allocation. Phase 4 changes that to original allocation minus confirmed settlements. `DebtCalculationService::confirmedSettlementsForHousing()` is the only subtraction hook. It returns an empty collection until Phase 4 replaces the method body.

`GET /finance/balances` is the three-query snapshot: paid, consumed, and members. `GET /finance/member-balances` is the same snapshot plus each member's receivable and payable totals from the debt service.

## What counts

| Source | Counts when | Contributes |
|---|---|---|
| `purchase_payments` | parent purchase is confirmed | total paid |
| `purchase_item_participants` | parent purchase is confirmed | total consumed |
| `purchase_debt_allocations` | parent purchase is confirmed | original pairwise debt |
| `settlements` | not in this phase | reduction of pairwise debt |

A member with no confirmed activity is still listed. Paid, consumed, and net are `"0.00"`.

Money values are strings with exactly two decimal places. A net can be negative (`"-33.33"`). Amounts on a debt row are always positive.

## Invariants

For a housing, over the purchases included in the figure:

1. `total_expenses = total_contributions = total_consumption`
2. `total_receivables = total_payables`
3. The sum of member nets is `"0.00"`, and that sum matches receivables minus payables from the debt service.

Outside production, a broken overview throws. The response is HTTP 500 `SERVER_ERROR`.

## Date filters

`from` and `to` are `Y-m-d`. Both are optional. `from` must be on or before `to`. The range is inclusive and applied to `purchases.purchased_at` (start of `from`, end of `to`).

It filters overview totals and member transaction history. It does not filter the all-time balance or debt endpoints. Phase 4 settlements use their own `paid_at` and are not filtered by this purchase range.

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
    "active_member_count": 4
  },
  "meta": null,
  "errors": null
}
```

`total_receivables` is the sum of positive member nets. `total_payables` is the sum of the absolute values of negative nets. Phase 4 will add `total_confirmed_settlements`.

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

A fully settled pair is omitted. A settlement larger than the original debt is rejected by Phase 4 before it can be stored; if one were present the read would fail with HTTP 500.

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

`direction` is `receivable` when the counterparty owes this member, and `payable` when this member owes the counterparty. Amounts are positive.

## `GET /api/v1/members/{member}/transactions`

Optional query: `type` (`contribution`, `consumption`, or `settlement`), `from`, `to`, `per_page`, `page`.

The list is the member's confirmed payments, confirmed item shares, and settlements, merged and ordered by date descending, then paginated. Settlement rows are empty until Phase 4.

```json
{ "type": "contribution", "purchase_id": 5, "purchase_title": "Friday", "amount": "100.00", "date": "2026-12-01T10:00:00+00:00" }
```

```json
{ "type": "consumption", "purchase_id": 5, "item_id": 3, "product_name": "Sweets", "amount": "33.33", "date": "2026-12-01T10:00:00+00:00" }
```

```json
{ "type": "settlement", "settlement_id": 2, "counterparty": { "id": 1, "display_name": "Ahmed" }, "amount": "50.00", "date": "2026-12-02T10:00:00+00:00" }
```

The settlement example is the Phase 4 shape. This phase returns no settlement rows.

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

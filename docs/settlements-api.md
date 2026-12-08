# Settlements API

A settlement is a directional payment from a debtor to a creditor. `from_member_id` pays `to_member_id` and reduces only `outstanding(from → to)`.

If Mahmoud owes Ahmed 16.66 and Ahmed owes Mahmoud 10.00, those are two obligations. Settling one does not reduce the other. The system does not net them.

## Lifecycle

```text
create → pending → confirm → confirmed
               ↘ cancel              ↘ cancel
                cancelled             cancelled
```

`pending` has no effect on outstanding debt. The creator (the payer) or an admin can cancel it.

`confirmed` reduces that direction until it is cancelled. Only an admin can confirm. Only an admin can cancel a confirmed settlement. Cancellation does not delete the row. Reads ignore every status except `confirmed`, so the debt comes back on its own.

`cancelled` is terminal. A second cancel is HTTP 422 `settlement_not_cancellable`.

## Partial payments

One settlement can be any positive amount up to the outstanding debt in that direction. Closing 16.66 with 8.00 and then 8.66 is two settlements. After the first confirm, outstanding is 8.66. After the second, it is 0.00 and the pair disappears from the debt list. A further 0.01 is HTTP 422 `settlement_exceeds_debt`.

The amount is checked at create and again inside the confirm transaction. Create is a soft check: another confirm can shrink the debt before this one is confirmed. Confirm locks the settlement row and checks outstanding again.

## Money and dates

`amount` is a string with two decimal places. `paid_at` cannot be in the future. Overview purchase totals use `purchases.purchased_at`. `total_confirmed_settlements` and settlement history use `paid_at`.

Member nets (`total_paid − total_consumed`) do not include settlements. Their sum stays `0.00`. Profile `total_receivables` and `total_payables` are the outstanding amounts after confirmed settlements. `total_settlements_paid` and `total_settlements_received` are informational.

## Purchase cancellation

Debt rows for a cancelled purchase stay in the database and are excluded by `purchases.status = confirmed`. A confirmed settlement against that debt is not cancelled automatically. Outstanding for the pair becomes `max(0, remaining allocation − confirmed settlements)`. When the settlement is larger, the read returns `0.00` and logs a warning outside production. The settlement row stays `confirmed`. Restore the purchase or cancel the settlement to clear the overlap. This is a known limitation.

## Authorization

| Action | Admin | Payer (`from_member`) | Another member |
|---|---|---|---|
| Create for any member | yes | only when `from` is themselves | no |
| Confirm | yes | no | no |
| Cancel pending | yes | yes, their own | no |
| Cancel confirmed | yes | no | no |
| View list or one settlement | yes | yes | yes |

An inactive account is HTTP 403 `inactive_account`. A settlement in another housing is HTTP 404. A second confirm is HTTP 422 `settlement_not_pending`, not 403, because an admin is allowed to call confirm and the service rejects the status.

`lockForUpdate()` runs inside the confirm and cancel transactions. SQLite does not wait on that lock, so two confirms of different rows can both pass the outstanding check under SQLite. MySQL holds the row lock for the settlement being confirmed. Two confirms of the same row still end with one confirmed row and HTTP 422 on the second call.

## `POST /api/v1/settlements`

Creates a pending settlement. HTTP 201.

```json
{
  "from_member_id": 4,
  "to_member_id": 1,
  "amount": "8.00",
  "paid_at": "2026-12-01T10:00:00+00:00",
  "notes": null
}
```

`from_member_id` and `to_member_id` must be different active members of the current housing. The amount must be greater than 0 and no greater than the outstanding debt in that direction.

```json
{
  "success": true,
  "message": "Settlement created.",
  "data": {
    "id": 1,
    "from_member": { "id": 4, "display_name": "Mahmoud" },
    "to_member": { "id": 1, "display_name": "Ahmed" },
    "amount": "8.00",
    "paid_at": "2026-12-01T10:00:00+00:00",
    "status": { "value": "pending", "label": "Pending" },
    "notes": null,
    "created_by": { "id": 1, "display_name": "Ahmed" },
    "confirmed_by": null,
    "confirmed_at": null,
    "cancelled_by": null,
    "cancelled_at": null,
    "cancellation_reason": null
  },
  "meta": null,
  "errors": null
}
```

## `POST /api/v1/settlements/{settlement}/confirm`

Admin only. HTTP 200, message `Settlement confirmed.` The same create rules run again. Outstanding is read with `DebtCalculationService::outstandingBetween`.

## `POST /api/v1/settlements/{settlement}/cancel`

```json
{ "cancellation_reason": "Paid the wrong member, reversing it." }
```

The reason is 10 to 1000 characters. HTTP 200, message `Settlement cancelled.`

## `GET /api/v1/settlements`

Paginated. Filters: `status` (`pending`, `confirmed`, `cancelled`), `from_member_id`, `to_member_id`, `from`, `to` on `paid_at`, `per_page` (default 20, max 100), `sort` (`paid_at` or `created_at`, descending, default `paid_at`).

## `GET /api/v1/settlements/{settlement}`

One settlement with both members. Another housing's id is HTTP 404.

## Transaction history

`GET /members/{id}/transactions?type=settlement` returns confirmed rows only:

- `settlement_paid` when this member is `from_member`
- `settlement_received` when this member is `to_member`

Pending and cancelled settlements are not history rows.

# Purchases API (drafts)

Base path: `/api/v1`. Every route requires `Authorization: Bearer <token>` and an active user. Send `X-Housing-Id` when the user belongs to more than one housing.

Money fields are strings with two decimal places (`"100.00"`). Quantities are strings with three decimal places (`"2.500"`). `total_amount` and each item `total_price` are derived. Clients do not send them.

A new draft starts at `total_amount` `"0.00"`. Each item's `total_price` is `quantity × unit_price`, rounded half away from zero to two decimals. The purchase total is the sum of its item totals and is saved in the same transaction as the item change.

Deleting a draft removes its items, payments, and participants. Confirmed and cancelled purchases reject every mutation with HTTP 422, `code` `BUSINESS_RULE_VIOLATION`, `sub_code` `purchase_not_draft`. An admin confirms a draft with `POST /purchases/{id}/confirm` and cancels a confirmed purchase with `POST /purchases/{id}/cancel`. Cancelling does not delete debt rows.

Successful JSON responses use the shared envelope (`success`, `message`, `data`, `meta`, `errors`) and omit `code` and `sub_code`. Deletes return HTTP 204 with an empty body. A purchase, item, payment, or participant outside the caller's housing is HTTP 404 `NOT_FOUND`.

## Purchases

| Method | Path | Auth |
|---|---|---|
| GET | `/purchases` | Active member of the current housing |
| POST | `/purchases` | Active member of the current housing |
| GET | `/purchases/{purchase}` | Same housing |
| PUT | `/purchases/{purchase}` | Same housing, draft only |
| DELETE | `/purchases/{purchase}` | Same housing, draft only |

### Create body

```json
{
  "title": "Weekly groceries",
  "purchased_at": "2026-12-01 10:00:00",
  "notes": "Market"
}
```

`title` is required, 1–200 characters. `purchased_at` is required and cannot be in the future. `notes` is optional, up to 2000 characters.

The created purchase is a draft. `created_by` is the caller's housing member (`id`, `display_name`). `confirmed_by`, `confirmed_at`, `cancelled_by`, `cancelled_at`, and `cancellation_reason` are null. `status` is `{ "value": "draft", "label": "Draft" }`.

### List filters

| Query | Behavior |
|---|---|
| `status` | `draft`, `confirmed`, or `cancelled`. Default: all. |
| `created_by` | Housing member id in the current housing. |
| `from`, `to` | Inclusive dates on `purchased_at`. |
| `search` | `LIKE` match on `title`. |
| `per_page` | Default 20. Values below 1 or non-numeric become 20. Values above 100 become 100. |
| `sort` | `created_at` (default), `purchased_at`, or `total_amount`. Always descending. |
| `include` | Comma-separated `items`, `payments`, `items.participants`, `allocations`. `participants` is accepted as an alias of `items.participants`. Default: none of these relations are loaded. |

The detail endpoint always includes items, each item's participants, and payments. The list includes them only when requested.

## Items

| Method | Path |
|---|---|
| POST | `/purchases/{purchase}/items` |
| PUT | `/purchases/{purchase}/items/{item}` |
| DELETE | `/purchases/{purchase}/items/{item}` |

```json
{
  "category_id": 1,
  "product_name": "Oil",
  "quantity": "2.5",
  "unit_price": "40.00",
  "notes": null
}
```

`category_id` must be an active category in the current housing. `product_name` is 1–200 characters. `quantity` is greater than 0, at most `999999.999`, with up to 3 decimal places. `unit_price` is greater than 0, at most `9999999999.99`, with up to 2 decimal places. `notes` is optional, up to 1000 characters.

Example: quantity `2.5` and unit price `40.00` store `total_price` `"100.00"`. Quantity `11.111` and unit price `3.00` store `"33.33"`. The purchase `total_amount` is recomputed after every item create, update, and delete.

The category object on an item is only `id` and `name`. A category from another housing, or an inactive category, is HTTP 422 on `category_id`.

## Payments

| Method | Path |
|---|---|
| GET | `/purchases/{purchase}/payments` |
| POST | `/purchases/{purchase}/payments` |
| PUT | `/purchases/{purchase}/payments/{payment}` |
| DELETE | `/purchases/{purchase}/payments/{payment}` |

```json
{
  "member_id": 1,
  "amount": "25.50",
  "notes": "Cash"
}
```

`member_id` must be an active member of the current housing and unique on the purchase. `amount` is greater than 0, at most `9999999999.99`, with up to 2 decimal places. `notes` is optional, up to 1000 characters.

A member may pay without consuming, and a consumer may have no payment. The list is paginated (`per_page`, newest first). `payment_exceeds_total` is reserved for confirmation and is not enforced here.

## Participants

| Method | Path |
|---|---|
| GET | `/purchase-items/{item}/participants` |
| POST | `/purchase-items/{item}/participants` |
| PUT | `/purchase-items/{item}/participants/{participant}` |
| DELETE | `/purchase-items/{item}/participants/{participant}` |

```json
{
  "member_id": 2,
  "share_amount": "40.00"
}
```

`member_id` follows the same active-member rule and is unique on the item. `share_amount` is optional. Omit it, or send null, to split the item total equally.

Equal split uses integer cents. Members are ordered by member id ascending. The first `total cents % count` members each receive one extra cent. `100.00` across two members is `50.00` and `50.00`. `100.00` across three members is `33.34`, `33.33`, and `33.33`.

Custom shares must add up to the item total. When one other participant already exists, the remainder is assigned to that participant and must stay greater than zero. When two or more others exist, their shares are left unchanged; if the new total of shares is not the item total, the request fails with HTTP 422 `shares_mismatch` and the transaction is rolled back. A lone explicit share must equal the item total.

Removing a participant from an equal split reallocates the item total equally across whoever remains. Removing a participant from a custom split does not rewrite the other shares; it fails with `shares_mismatch` because the remainder would no longer equal the item total.

Different items in one purchase may have different participants. The list is paginated and ordered by member id.

## Errors

| Situation | HTTP | code | sub_code |
|---|---:|---|---|
| Validation failed | 422 | `VALIDATION_ERROR` | null |
| Purchase is not a draft | 422 | `BUSINESS_RULE_VIOLATION` | `purchase_not_draft` |
| Shares do not add up to the item total | 422 | `BUSINESS_RULE_VIOLATION` | `shares_mismatch` |
| Record is outside the caller's housing | 404 | `NOT_FOUND` | null |
| Inactive or left caller | 403 | `FORBIDDEN` | `housing_forbidden` |
| No token | 401 | `UNAUTHENTICATED` | null |
| Confirm or cancel by a non-admin | 403 | `FORBIDDEN` | null |
| Purchase is not confirmed | 422 | `BUSINESS_RULE_VIOLATION` | `purchase_not_confirmed` |
| Confirm validation failed | 422 | `BUSINESS_RULE_VIOLATION` | see `docs/api-error-codes.md` |

## Confirm and cancel

Both routes require an active admin of the purchase housing. Another housing's admin receives 404 from the purchase binding.

`POST /purchases/{purchase}/confirm` has no body. The purchase must be a draft with at least one item, every item total equal to quantity × unit price, the purchase total equal to the sum of item totals, every item fully shared, and contributions equal to the purchase total. Every payer and participant must be an active member of that housing, with an active user. The first failure returns 422 and writes no allocation rows.

```json
{
  "success": true,
  "message": "Purchase confirmed.",
  "data": {
    "status": { "value": "confirmed", "label": "Confirmed" },
    "debt_allocations": [
      {
        "debtor": { "id": 4, "display_name": "Mahmoud" },
        "creditor": { "id": 1, "display_name": "Ahmed" },
        "amount": "16.66"
      }
    ]
  }
}
```

`GET /purchases/{id}?include=allocations` returns the same rows. Without `include`, `debt_allocations` is omitted. A draft requested with `include=allocations` returns an empty array.

`POST /purchases/{purchase}/cancel`

```json
{ "cancellation_reason": "Entered the wrong shop receipt." }
```

`cancellation_reason` is required, 10–1000 characters. The response message is `Purchase cancelled.` Only a confirmed purchase can be cancelled. A draft or an already cancelled purchase returns `purchase_not_confirmed`.

## Debt allocation algorithm

For a confirmed purchase, `net(member) = total paid − total consumed`. A positive net is a creditor. A negative net is a debtor. A zero net is neither.

Debtors and creditors are sorted by member id ascending. A two-pointer walk emits `min(debtor remaining, creditor remaining)` and advances whichever side reaches zero. A member cannot be both, so a row never has the same debtor and creditor. Amounts use `Money` (bcmath, scale 2). Rows are inserted in one bulk insert inside the confirm transaction. If every net is zero, no rows are inserted.

The positive nets must equal the absolute negative nets. If they do not, confirmation fails with HTTP 500 because the stored purchase is corrupt.

Worked results:

1. Paid M1 100, M2 150, M3 50. Consumed M1 100, M2 100, M4 100. Rows: M4→M2 50.00, M4→M3 50.00.
2. Scenario A (300.00, meal/drinks/sweets). Rows: M4→M1 16.66, M4→M2 16.67.
3. Paid M1 100, M2 100. Consumed M3 100, M4 100. Rows: M3→M1 100.00, M4→M2 100.00.
4. Paid M1 100, M2 50, M3 150. Consumed M4 300. Rows: M4→M1 100.00, M4→M2 50.00, M4→M3 150.00.
5. 100.00 split 33.34 + 33.33 + 33.33 and paid in that same member-id order. Zero rows.

## Immutability

`confirm` locks the purchase row with `lockForUpdate()` and runs in one database transaction. SQLite tests ignore `FOR UPDATE`; MySQL holds the lock until commit. A second confirm returns 422 `purchase_not_draft`. A second cancel returns 422 `purchase_not_confirmed`.

After confirmation or cancellation, every draft mutation returns 422 `purchase_not_draft`: purchase update and delete, and every item, payment, and participant create, update, and delete.

## Cancellation and balances

Allocation rows are not deleted when a purchase is cancelled, and items, payments, and participants stay. A later balance query must count a purchase only while `purchases.status` is `confirmed`.

## Acceptance scenario A

Housing members Ahmed (admin), Mohamed, Ali, and Mahmoud. Categories Meals, Drinks, and Sweets. One draft of 300.00:

- Meal 100.00 split equally by Ahmed and Mohamed.
- Drinks 100.00 split equally by Mohamed and Ali.
- Sweets 100.00 split equally by Ahmed, Mohamed, and Mahmoud (33.34, 33.33, 33.33 by member id).
- Payments: Ahmed 100.00, Mohamed 150.00, Ali 50.00.

Nets: Ahmed +16.66, Mohamed +16.67, Ali 0.00, Mahmoud −33.33. Confirm writes exactly two rows, Mahmoud→Ahmed 16.66 and Mahmoud→Mohamed 16.67. Their sum is 33.33, the positive nets sum to 33.33, and every member net sums to 0.00.


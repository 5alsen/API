# Activity logs

Append-only audit of financial and administrative actions. Part 3 will expand this stub.

## Semantics

Rows are inserted once. The model rejects updates, deletes, and force deletes. There is no `updated_at` and no soft delete. A correction is a new row.

Logging runs inside the existing purchase and settlement transactions, after the mutation succeeds and before commit. A failed confirmation rolls the log back with the purchase or settlement. Member and category logs are written after the successful update. Logging does not open a new transaction and does not change balances, debt allocation, or validation rules.

## What is stored

Each row records the housing, the acting user, the acting membership, the action, the entity type and id, optional old and new values, a short description, and `created_at`.

Descriptions are localized (`messages.activity_*`). Action labels are localized (`enums.activity_action.*`).

## What is not stored

`old_values` and `new_values` drop these keys before insert, including nested arrays:

`password`, `password_confirmation`, `token`, `api_token`, `remember_token`, `secret`, `authorization`.

Passwords, API tokens, and session tokens are never written to the log.

## Endpoints

Admin only. The caller must be an active admin of the current housing. Another housing's row is `404`. A non-admin of the same housing is `403`.

`GET /api/v1/activity-logs`

Filters: `entity_type`, `entity_id`, `action`, `user_id`, `from`, `to`, `per_page`.

Sorted by `created_at` descending. Paginated.

`GET /api/v1/activity-logs/{id}`

### List envelope

```json
{
  "success": true,
  "message": "تم استرجاع سجل الأنشطة.",
  "data": [
    {
      "id": 42,
      "action": { "value": "purchase.confirmed", "label": "تأكيد عملية شراء" },
      "entity_type": "Purchase",
      "entity_id": 7,
      "actor": { "id": 1, "display_name": "أحمد" },
      "old_values": { "status": "draft" },
      "new_values": { "status": "confirmed", "total_amount": "300.00" },
      "description": "تم تأكيد شراء \"شرا السوق\".",
      "created_at": "2026-12-08T15:30:00+00:00"
    }
  ],
  "meta": {
    "current_page": 1,
    "per_page": 20,
    "total": 1,
    "last_page": 1,
    "from": 1,
    "to": 1
  },
  "errors": null
}
```

### Show envelope

Same object under `data`, with `meta` null.

# التسويات API

## Overview

تسوية هي مبلغ يدفعه مدين إلى دائن ويخفض ديناً واحداً في هذا الاتجاه فقط. `from_member_id` يدفع `to_member_id`. إن كان محمود يدين لأحمد بـ `16.66` وأحمد يدين لمحمود بـ `10.00` فهذان التزامان؛ سداد أحدهما لا يمس الآخر.

`pending` لا يغيّر الدين. `confirmed` يخفض هذا الاتجاه حتى يُلغى. `cancelled` نهائي والصف يبقى.

## Base Path

`/api/v1/settlements`

## Authentication

Required: `Authorization: Bearer {token}`.

Housing header: `X-Housing-Id: {id}` (required if the user has 2+ housings).

| الإجراء | مدير | الدافع (`from_member`) | عضو آخر |
|---|---|---|---|
| إنشاء | لأي طرفين | فقط إذا كان هو `from` | لا |
| تأكيد | نعم | لا | لا |
| إلغاء معلّق | نعم | نعم، تسويته | لا |
| إلغاء مؤكد | نعم | لا | لا |
| عرض القائمة أو واحدة | نعم | نعم | نعم |

## Endpoints

| Method | Path | Auth | Role | Purpose |
|---|---|---|---|---|
| GET | `/api/v1/settlements` | ✅ | أي عضو نشط | قائمة التسويات |
| POST | `/api/v1/settlements` | ✅ | مدير، أو الدافع لنفسه | إنشاء تسوية معلّقة |
| GET | `/api/v1/settlements/{settlement}` | ✅ | أي عضو نشط | تسوية واحدة |
| POST | `/api/v1/settlements/{settlement}/confirm` | ✅ | مدير | تأكيد |
| POST | `/api/v1/settlements/{settlement}/cancel` | ✅ | مدير، أو الدافع إن كانت معلّقة | إلغاء |

## Request / Response Examples

شكل التسوية:

```json
{
  "id": 1,
  "from_member": { "id": 4, "display_name": "محمود" },
  "to_member": { "id": 1, "display_name": "أحمد" },
  "amount": "8.00",
  "paid_at": "2026-12-01T10:00:00+00:00",
  "status": { "value": "pending", "label": "قيد الانتظار" },
  "notes": null,
  "created_by": { "id": 1, "display_name": "أحمد" },
  "confirmed_by": null,
  "confirmed_at": null,
  "cancelled_by": null,
  "cancelled_at": null,
  "cancellation_reason": null,
  "created_at": "2026-12-08T15:19:43+00:00",
  "updated_at": "2026-12-08T15:19:43+00:00"
}
```

`status.value`: `pending` أو `confirmed` أو `cancelled`. `label` للعرض: "قيد الانتظار" أو "مؤكد" أو "ملغي".

### قائمة التسويات

**Request:**

```http
GET /api/v1/settlements?status=pending&from_member_id=4&to_member_id=1&from=2026-12-01&to=2026-12-31&sort=paid_at&per_page=20&page=1
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
X-Locale: ar
```

**Response 200:**

```json
{
  "success": true,
  "message": "تم استرجاع التسويات.",
  "data": [
    {
      "id": 1,
      "from_member": { "id": 4, "display_name": "محمود" },
      "to_member": { "id": 1, "display_name": "أحمد" },
      "amount": "8.00",
      "paid_at": "2026-12-01T10:00:00+00:00",
      "status": { "value": "pending", "label": "قيد الانتظار" },
      "notes": null,
      "created_by": { "id": 4, "display_name": "محمود" },
      "confirmed_by": null,
      "confirmed_at": null,
      "cancelled_by": null,
      "cancelled_at": null,
      "cancellation_reason": null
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

### إنشاء تسوية

**Request:**

```http
POST /api/v1/settlements
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
Content-Type: application/json
X-Locale: ar

{
  "from_member_id": 4,
  "to_member_id": 1,
  "amount": "8.00",
  "paid_at": "2026-12-01T10:00:00+00:00",
  "notes": null
}
```

الطرفان عضوان نشطان مختلفان في السكن. `amount` نص أكبر من 0 ولا يتجاوز الدين القائم في هذا الاتجاه، وحتى `9999999999.99`. `paid_at` ليس في المستقبل. `notes` حتى 1000.

يمكن إغلاق `16.66` بتسويتين `8.00` ثم `8.66`. بعد الأولى يصبح القائم `8.66`. بعد الثانية يختفي الزوج من قائمة الديون. `0.01` بعدها ترجع `settlement_exceeds_debt`.

الفحص عند الإنشاء فحص أولي: تأكيد تسوية أخرى قد يخفض الدين قبل تأكيد هذه. التأكيد يعيد الفحص داخل المعاملة.

**Response 201:**

```json
{
  "success": true,
  "message": "تم تسجيل التسوية بنجاح.",
  "data": {
    "id": 1,
    "from_member": { "id": 4, "display_name": "محمود" },
    "to_member": { "id": 1, "display_name": "أحمد" },
    "amount": "8.00",
    "paid_at": "2026-12-01T10:00:00+00:00",
    "status": { "value": "pending", "label": "قيد الانتظار" },
    "notes": null,
    "created_by": { "id": 1, "display_name": "أحمد" },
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

### تسوية واحدة

**Request:**

```http
GET /api/v1/settlements/1
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
X-Locale: ar
```

**Response 200:**

```json
{
  "success": true,
  "message": "تم استرجاع بيانات التسوية.",
  "data": {
    "id": 1,
    "from_member": { "id": 4, "display_name": "محمود" },
    "to_member": { "id": 1, "display_name": "أحمد" },
    "amount": "8.00",
    "paid_at": "2026-12-01T10:00:00+00:00",
    "status": { "value": "pending", "label": "قيد الانتظار" },
    "notes": null,
    "created_by": { "id": 1, "display_name": "أحمد" },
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

معرّف سكن آخر هو 404.

### تأكيد

**Request:**

```http
POST /api/v1/settlements/1/confirm
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
X-Locale: ar
```

بلا جسم. للمدير. يُعاد فحص المبلغ مقابل الدين القائم.

**Response 200:**

```json
{
  "success": true,
  "message": "تم تأكيد التسوية بنجاح.",
  "data": {
    "id": 1,
    "amount": "8.00",
    "status": { "value": "confirmed", "label": "مؤكد" },
    "from_member": { "id": 4, "display_name": "محمود" },
    "to_member": { "id": 1, "display_name": "أحمد" },
    "confirmed_by": { "id": 1, "display_name": "أحمد" },
    "confirmed_at": "2026-12-08T15:19:43+00:00",
    "paid_at": "2026-12-01T10:00:00+00:00"
  },
  "meta": null,
  "errors": null
}
```

تأكيد ثانٍ هو `settlement_not_pending` وليس 403، لأن المدير مسموح له باستدعاء التأكيد والحالة هي سبب الرفض.

### إلغاء

**Request:**

```http
POST /api/v1/settlements/1/cancel
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
Content-Type: application/json
X-Locale: ar

{ "cancellation_reason": "دُفع للعضو الخطأ، ويُعكس القيد." }
```

السبب من 10 إلى 1000 حرفاً.

**Response 200:**

```json
{
  "success": true,
  "message": "تم إلغاء التسوية بنجاح.",
  "data": {
    "id": 1,
    "status": { "value": "cancelled", "label": "ملغي" },
    "amount": "8.00",
    "cancelled_by": { "id": 1, "display_name": "أحمد" },
    "cancelled_at": "2026-12-08T15:19:43+00:00",
    "cancellation_reason": "دُفع للعضو الخطأ، ويُعكس القيد."
  },
  "meta": null,
  "errors": null
}
```

إلغاء المؤكَّد يعيد الدين في القراءات لأن القراءات تحسب `confirmed` فقط. الصف لا يُحذف. إلغاء ثانٍ هو `settlement_not_cancellable`.

## Error Responses

| HTTP | code | sub_code | Arabic message | When |
|---|---|---|---|---|
| 422 | `BUSINESS_RULE_VIOLATION` | `settlement_same_member` | "لا يمكن أن يكون المرسل والمستقبل نفس الشخص." | `from_member_id` = `to_member_id` |
| 422 | `BUSINESS_RULE_VIOLATION` | `settlement_exceeds_debt` | "المبلغ يتجاوز الدين المستحق." | عند الإنشاء أو التأكيد |
| 422 | `BUSINESS_RULE_VIOLATION` | `settlement_not_pending` | "يمكن تأكيد التسويات المعلقة فقط." | تأكيد غير معلّق |
| 422 | `BUSINESS_RULE_VIOLATION` | `settlement_not_cancellable` | "لا يمكن إلغاء تسوية ملغاة بالفعل." | إلغاء ملغاة |
| 422 | `BUSINESS_RULE_VIOLATION` | `inactive_member_in_settlement` | "يجب أن يكون طرفا التسوية من الأعضاء النشطين." | أحد الطرفين ليس `active` |
| 422 | `VALIDATION_ERROR` | `null` | "البيانات المرسلة غير صحيحة." | مبلغ غير صالح أو تاريخ مستقبلي أو سبب قصير أو عضو خارج السكن |
| 403 | `FORBIDDEN` | `null` | "ليس لديك صلاحية للقيام بهذا الإجراء." | إنشاء عن الغير، أو تأكيد من غير مدير، أو إلغاء مؤكد من الدافع |
| 404 | `NOT_FOUND` | `null` | "العنصر المطلوب غير موجود." | تسوية سكن آخر |
| 403 | `FORBIDDEN` | `inactive_account` | "هذا الحساب غير نشط. يرجى التواصل مع مدير السكن." | الحساب غير نشط |

## Filters & Pagination

| Query | Behavior |
|---|---|
| `status` | `pending` أو `confirmed` أو `cancelled` |
| `from_member_id` | عضو في السكن |
| `to_member_id` | عضو في السكن |
| `from`, `to` | `Y-m-d` على `paid_at`. `from` في أو قبل `to` |
| `sort` | `paid_at` (الافتراضي) أو `created_at`. تنازلي، ثم `id` تنازلي |
| `per_page` | افتراضي 20، والحد 100 |
| `page` | رقم الصفحة |

## State Machine

```text
إنشاء → pending → confirm → confirmed
                 ↘ cancel              ↘ cancel
                  cancelled             cancelled
```

| من | الإجراء | إلى | من ينفّذ | أثر على الدين |
|---|---|---|---|---|
| — | POST | `pending` | مدير أو الدافع لنفسه | لا شيء |
| `pending` | confirm | `confirmed` | مدير | يخفض هذا الاتجاه |
| `pending` | cancel | `cancelled` | مدير أو الدافع | لا شيء |
| `confirmed` | cancel | `cancelled` | مدير | الدين يعود في القراءات |
| `cancelled` | cancel | مرفوض | — | `settlement_not_cancellable` |
| غير `pending` | confirm | مرفوض | — | `settlement_not_pending` |

`cancelled` نهائي.

## Cross-References

- الدين قبل التسوية يُنشأ بتأكيد الشراء: [المشتريات](../purchases/README.md).
- أثر التسوية على القائم والصافي: [المالية](../finance/README.md) و[docs/finance-api.md](../../finance-api.md).
- `GET /members/{id}/transactions?type=settlement` يرجع المؤكد فقط: [الأعضاء](../members/README.md).
- [docs/api-error-codes.md](../../api-error-codes.md).

## Gotchas

- `amount` نص بخانتين. أرسله نصاً.
- `status.value` للمنطق و`status.label` للعرض.
- الصافي (`مدفوع − مستهلك`) لا يشمل التسويات ويبقى مجموعه `"0.00"`.
- إلغاء شراء بعد تسوية مؤكدة لا يلغي التسوية. القائم يُقصّ إلى `"0.00"` ويُسجَّل تحذير خارج الإنتاج.
- أخفِ التأكيد عن غير المدير. أخفِ إلغاء المؤكد عن الدافع. أبقِ إلغاء المعلّق للدافع.

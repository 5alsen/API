# المالية API

## Overview

قراءات فقط: نظرة عامة على السكن، أرصدة الأعضاء، والديون القائمة بين كل زوج. كل رقم مالي يُحسب من المشتريات المؤكدة. الدين القائم هو التوزيع الأصلي ناقص التسويات المؤكدة في نفس الاتجاه. المسودات والملغى لا تُحسب. كتابة التسوية في [التسويات](../settlements/README.md).

مرجع الحساب والقيود: [docs/finance-api.md](../../finance-api.md). هذه الصفحة عقد المسارات.

## Base Path

`/api/v1/finance`

الملف المالي ومعاملات العضو وديونه تحت `/api/v1/members/{member}/` وموثّقة في [الأعضاء](../members/README.md).

## Authentication

Required: `Authorization: Bearer {token}`.

Housing header: `X-Housing-Id: {id}` (required if the user has 2+ housings).

أي عضو نشط يقرأ أرقام كل الأعضاء في سكنه. عضو سكن آخر هو 404.

## Endpoints

| Method | Path | Auth | Role | Purpose |
|---|---|---|---|---|
| GET | `/api/v1/finance/overview` | ✅ | أي عضو نشط | مجاميع السكن |
| GET | `/api/v1/finance/balances` | ✅ | أي عضو نشط | لقطة صافي سريعة |
| GET | `/api/v1/finance/member-balances` | ✅ | أي عضو نشط | اللقطة مع الذمم |
| GET | `/api/v1/finance/debts` | ✅ | أي عضو نشط | الديون القائمة بين الأزواج |

## Request / Response Examples

المبالغ نصوص بخانتين. الصافي قد يكون سالباً (`"-33.33"`). مبلغ الدين موجب دائماً.

ما يُحتسب:

| المصدر | يُحتسب عندما | يساهم في |
|---|---|---|
| مدفوعات الشراء | العملية `confirmed` | إجمالي المدفوع |
| حصص العناصر | العملية `confirmed` | إجمالي المستهلك |
| توزيع الدين | العملية `confirmed` | الدين الأصلي للزوج |
| التسويات | `status = confirmed` | تخفيض ذلك الاتجاه |

عضو بلا نشاط مؤكد يظهر بقيم `"0.00"`. مجموع صافي الأعضاء `"0.00"`. `total_receivables` يساوي `total_payables`.

### النظرة العامة

**Request:**

```http
GET /api/v1/finance/overview?from=2026-12-01&to=2026-12-31
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
X-Locale: ar
```

`from` و`to` اختياريان بصيغة `Y-m-d`، و`from` في أو قبل `to`. مصروفات ومساهمات واستهلاك الفترة تُصفّى بـ `purchases.purchased_at`. `total_confirmed_settlements` يُصفّى بـ `paid_at` عند إرسال أحد الطرفين. `total_receivables` و`total_payables` لقطة حالية ولا تتأثر بالفترة.

**Response 200:**

```json
{
  "success": true,
  "message": "تم استرجاع النظرة العامة.",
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

### الأرصدة

**Request:**

```http
GET /api/v1/finance/balances
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
X-Locale: ar
```

بلا فلاتر. مرتبة بمعرّف العضو تصاعدياً. ليست مرقّمة.

**Response 200:**

```json
{
  "success": true,
  "message": "تم استرجاع الأرصدة.",
  "data": [
    {
      "member_id": 4,
      "display_name": "محمود",
      "total_paid": "0.00",
      "total_consumed": "33.33",
      "net_balance": "-33.33"
    }
  ],
  "meta": null,
  "errors": null
}
```

`net_balance` = المدفوع − المستهلك. التسويات لا تغيّره.

### أرصدة الأعضاء مع الذمم

**Request:**

```http
GET /api/v1/finance/member-balances
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
X-Locale: ar
```

**Response 200:**

```json
{
  "success": true,
  "message": "تم استرجاع أرصدة الأعضاء.",
  "data": [
    {
      "member_id": 4,
      "display_name": "محمود",
      "total_paid": "0.00",
      "total_consumed": "33.33",
      "net_balance": "-33.33",
      "total_receivables": "0.00",
      "total_payables": "33.33"
    }
  ],
  "meta": null,
  "errors": null
}
```

`total_receivables` و`total_payables` ذمم قائمة بعد التسويات المؤكدة. لقطة `/balances` لا تتضمنهما.

### الديون

**Request:**

```http
GET /api/v1/finance/debts?debtor_id=4&creditor_id=1&min_amount=0&per_page=20&page=1
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
X-Locale: ar
```

**Response 200:**

```json
{
  "success": true,
  "message": "تم استرجاع الديون.",
  "data": [
    {
      "debtor": { "id": 4, "display_name": "محمود" },
      "creditor": { "id": 1, "display_name": "أحمد" },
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

الترتيب: معرّف المدين ثم معرّف الدائن. `amount` هو القائم، ويساوي التوزيع الأصلي إن لم توجد تسويات. الزوج المسدَّد بالكامل يُحذف من القائمة. إن تجاوزت التسويات المؤكدة ما تبقى من التوزيع يُحذف الزوج ويُسجَّل تحذير خارج الإنتاج. الاتجاهان لا يُصفَّيان بعضهما.

القائمة لكل الزمن. لا `from` ولا `to` هنا.

## Error Responses

هذه القراءات لا تضيف `sub_code` خاصاً بها.

| HTTP | code | sub_code | Arabic message | When |
|---|---|---|---|---|
| 422 | `VALIDATION_ERROR` | `null` | "البيانات المرسلة غير صحيحة." | تاريخ غير صالح، أو `from` بعد `to`، أو عضو خارج السكن في فلتر الدين |
| 404 | `NOT_FOUND` | `null` | "العنصر المطلوب غير موجود." | `X-Housing-Id` لسكن بلا عضوية. ملف عضو سكن آخر موثّق في الأعضاء |
| 403 | `FORBIDDEN` | `inactive_account` | "هذا الحساب غير نشط. يرجى التواصل مع مدير السكن." | الحساب غير نشط |
| 403 | `FORBIDDEN` | `housing_forbidden` | "ليس لديك صلاحية الوصول لهذا السكن." | عضوية غير نشطة |
| 401 | `UNAUTHENTICATED` | `null` | "يجب تسجيل الدخول أولاً." | بلا رمز |
| 500 | `SERVER_ERROR` | `null` | "حدث خطأ غير متوقع. يرجى المحاولة مرة أخرى." | خارج الإنتاج: قيد النظرة العامة مكسور |

## Filters & Pagination

| Query | Endpoint | Behavior |
|---|---|---|
| `from`, `to` | overview | `Y-m-d` شامل. اختياري |
| `debtor_id` | debts | عضو في السكن الحالي |
| `creditor_id` | debts | عضو في السكن الحالي |
| `min_amount` | debts | رقم ≥ 0. يُبقي الديون الأكبر أو المساوية |
| `per_page` | debts | افتراضي 20، والحد 100 |
| `page` | debts | رقم الصفحة |

`/balances` و`/member-balances` بلا صفحات وبدون فلاتر.

## Cross-References

- [docs/finance-api.md](../../finance-api.md): تدفق البيانات، والقص عند تجاوز التسوية، وفرق هذا المسار عن تقرير النظرة العامة.
- [المشتريات](../purchases/README.md): مصدر المدفوع والمستهلك.
- [التسويات](../settlements/README.md): ما يُطرح من الدين.
- [الأعضاء](../members/README.md): الملف والمعاملات وديون عضو واحد.
- [التقارير](../reports/README.md): `finance` في نظرة التقارير لقطة ولا تُصفّى تسوياتها بـ `paid_at`.

## Gotchas

- لا تحوّل المبالغ إلى `number`. الصافي السالب نص يبدأ بـ `-`.
- لا تخفِ سطراً صافيه `"0.00"`؛ الخادم يرجعه.
- لون المدين والدائن من إشارة `net_balance` ومن `total_payables`، لا من تحويل النص إلى عدد عشري في جافاسكربت.
- حقل مال رقمي في الاستجابة خلل في الخادم. أبلغ عنه.

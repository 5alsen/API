# التقارير API

## Overview

تقارير إنفاق للقراءة. أي عضو نشط يرى نفس الأرقام التي يراها المدير. المصروفات والتصنيفات والأعضاء والسلاسل الزمنية من المشتريات المؤكدة، إلا إذا طلب تقرير المصروفات حالة أخرى. المسودات والملغى خارج هذه المجاميع. التسويات ليست إنفاقاً؛ تظهر فقط في كتلة `finance` داخل النظرة العامة.

المال والنسب نصوص بخانتين.

## Base Path

`/api/v1/reports`

## Authentication

Required: `Authorization: Bearer {token}`.

Housing header: `X-Housing-Id: {id}` (required if the user has 2+ housings).

## Endpoints

| Method | Path | Auth | Role | Purpose |
|---|---|---|---|---|
| GET | `/api/v1/reports/overview` | ✅ | أي عضو نشط | ملخص الفترة |
| GET | `/api/v1/reports/expenses` | ✅ | أي عضو نشط | المصروفات حسب شهر أو أسبوع أو يوم |
| GET | `/api/v1/reports/categories` | ✅ | أي عضو نشط | الإنفاق حسب التصنيف |
| GET | `/api/v1/reports/members` | ✅ | أي عضو نشط | المدفوع والمستهلك لكل عضو |
| GET | `/api/v1/reports/daily` | ✅ | أي عضو نشط | سلسلة يومية |
| GET | `/api/v1/reports/weekly` | ✅ | أي عضو نشط | سلسلة أسبوعية (الاثنين) |
| GET | `/api/v1/reports/monthly` | ✅ | أي عضو نشط | سلسلة شهرية |

## Request / Response Examples

المعاني:

| الرقم | المعنى |
|---|---|
| `total_expenses` | مجموع `total_amount` للمشتريات المؤكدة في الفترة |
| `total_receivables` / `total_payables` | مجموع الديون القائمة. لقطة حالية، غير مفلترة بالفترة، ومتساويان |
| `total_confirmed_settlements` | مجموع التسويات المؤكدة. في نظرة التقارير لقطة غير مفلترة بـ `paid_at` |
| `net_balance` | مدفوع − مستهلك من المؤكد فقط |
| مبلغ التصنيف | مجموع `total_price` لعناصر المشتريات المؤكدة |
| `percentage` | حصة التصنيف بخانتين بطريقة الباقي الأكبر |

الباقي الأكبر: كل حصة تُقرَّب للأسفل إلى `0.01`، والوحدات المتبقية تذهب لأكبر البواقي. التعادل يذهب لمعرّف التصنيف الأصغر. نسب نتيجة غير فارغة تجمع إلى `100.00`.

أعلى مساهم وأعلى مستهلك هما أكبر مبلغ موجب. التعادل لمعرّف العضو الأصغر. صاحب `"0.00"` ليس متصدراً. صفوف التصنيف: المبلغ الأكبر أولاً ثم المعرّف الأصغر.

`/finance/overview` يفلتر `total_confirmed_settlements` بـ `paid_at`. نظرة التقارير لا تفعل ذلك.

### النظرة العامة

**Request:**

```http
GET /api/v1/reports/overview?from=2026-12-01&to=2026-12-31
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
X-Locale: ar
```

بلا `from` و`to` تكون الفترة كل الزمن و`period.from` و`period.to` يساويان `null`. إرسال `from` فقط يجعل النهاية اليوم. إرسال `to` فقط بلا بداية.

**Response 200:**

```json
{
  "success": true,
  "message": "تم استرجاع تقرير النظرة العامة.",
  "data": {
    "period": { "from": null, "to": null },
    "purchases": {
      "count": 1,
      "total_expenses": "300.00",
      "average_per_purchase": "300.00"
    },
    "members": {
      "active_count": 4,
      "top_contributor": { "id": 2, "display_name": "محمد", "amount": "150.00" },
      "top_consumer": { "id": 2, "display_name": "محمد", "amount": "133.33" },
      "average_consumption_per_member": "75.00"
    },
    "categories": {
      "total_categories_used": 1,
      "top_category": { "id": 1, "name": "وجبات", "amount": "300.00", "percentage": "100.00" }
    },
    "finance": {
      "total_receivables": "33.33",
      "total_payables": "33.33",
      "total_confirmed_settlements": "0.00"
    }
  },
  "meta": null,
  "errors": null
}
```

المتوسطات بنصف بعيداً عن الصفر وخانتين. متوسط الاستهلاك = مصروفات مؤكدة ÷ عدد الأعضاء النشطين. قد يكون `top_contributor` أو `top_consumer` أو `top_category` مساوياً `null`.

### المصروفات

**Request:**

```http
GET /api/v1/reports/expenses?from=2026-12-01&to=2026-12-31&group=month&status=confirmed
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
X-Locale: ar
```

`group`: `month` (الافتراضي) أو `week` أو `day`. `status`: `confirmed` (الافتراضي) أو `draft` أو `all`. `all` يعني مسودة + مؤكد. الملغى لا يدخل المال أبداً، بما في ذلك `all`. `by_status` ما زال يعدّ المسودة والمؤكد والملغى داخل النافذة.

**Response 200:**

```json
{
  "success": true,
  "message": "تم استرجاع تقرير المصروفات.",
  "data": {
    "period": { "from": "2026-12-01", "to": "2026-12-31" },
    "total": "300.00",
    "by_status": { "draft_count": 0, "confirmed_count": 1, "cancelled_count": 0 },
    "grouping": "month",
    "by_month": [{ "month": "2026-12", "amount": "300.00" }]
  },
  "meta": null,
  "errors": null
}
```

`group=week` يرجع `by_week` ومفتاح الأسبوع هو الاثنين (`week`). `group=day` يرجع `by_day`. هذه السلال تعرض الفترات التي فيها إنفاق فقط ولا تملأ الفراغات.

### التصنيفات

**Request:**

```http
GET /api/v1/reports/categories?from=2026-12-01&to=2026-12-31
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
X-Locale: ar
```

**Response 200:**

```json
{
  "success": true,
  "message": "تم استرجاع تقرير التصنيفات.",
  "data": {
    "period": { "from": "2026-12-01", "to": "2026-12-31" },
    "total": "300.00",
    "categories": [
      {
        "id": 1,
        "name": "وجبات",
        "amount": "300.00",
        "percentage": "100.00",
        "purchase_count": 1,
        "item_count": 3
      }
    ]
  },
  "meta": null,
  "errors": null
}
```

تصنيف بلا عناصر مؤكدة في النافذة يُحذف. تصنيف غير نشط يبقى إن استُخدم. `purchase_count` عمليات مؤكدة مميزة. `item_count` صفوف العناصر. أسماء المنتجات (وجبة، مشروبات، حلويات) ليست تصنيفات.

### الأعضاء

**Request:**

```http
GET /api/v1/reports/members?from=2026-12-01&to=2026-12-31
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
X-Locale: ar
```

**Response 200:**

```json
{
  "success": true,
  "message": "تم استرجاع تقرير الأعضاء.",
  "data": {
    "period": { "from": "2026-12-01", "to": "2026-12-31" },
    "members": [
      {
        "id": 2,
        "display_name": "محمد",
        "status": "active",
        "total_paid": "150.00",
        "total_consumed": "133.33",
        "net_balance": "16.67",
        "purchase_count_as_payer": 1,
        "item_count_as_consumer": 3
      }
    ]
  },
  "meta": null,
  "errors": null
}
```

كل أعضاء السكن، بما فيهم من بلا نشاط في النافذة. الترتيب: `total_paid` تنازلي ثم معرّف العضو تصاعدي. `status` نص (`active` / `inactive` / `left`) وليس `{value, label}`.

### اليومي

**Request:**

```http
GET /api/v1/reports/daily?from=2026-12-01&to=2026-12-03
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
X-Locale: ar
```

**Response 200:**

```json
{
  "success": true,
  "message": "تم استرجاع التقرير اليومي.",
  "data": {
    "period": { "from": "2026-12-01", "to": "2026-12-03" },
    "grouping": "day",
    "series": [
      { "date": "2026-12-01", "amount": "300.00", "purchase_count": 1 },
      { "date": "2026-12-02", "amount": "0.00", "purchase_count": 0 },
      { "date": "2026-12-03", "amount": "0.00", "purchase_count": 0 }
    ]
  },
  "meta": null,
  "errors": null
}
```

### الأسبوعي

**Request:**

```http
GET /api/v1/reports/weekly
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
X-Locale: ar
```

**Response 200:**

```json
{
  "success": true,
  "message": "تم استرجاع التقرير الأسبوعي.",
  "data": {
    "period": { "from": "2026-11-09", "to": "2026-12-08" },
    "grouping": "week",
    "series": [
      { "date": "2026-11-30", "amount": "300.00", "purchase_count": 1 }
    ]
  },
  "meta": null,
  "errors": null
}
```

`date` هو اثنين ذلك الأسبوع، وقد يقع قبل `from` لأن الأسبوع يُدرج إذا تقاطع مع النافذة.

### الشهري

**Request:**

```http
GET /api/v1/reports/monthly?from=2026-10-01&to=2026-12-31
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
X-Locale: ar
```

**Response 200:**

```json
{
  "success": true,
  "message": "تم استرجاع التقرير الشهري.",
  "data": {
    "period": { "from": "2026-10-01", "to": "2026-12-31" },
    "grouping": "month",
    "series": [
      { "date": "2026-10", "amount": "0.00", "purchase_count": 0 },
      { "date": "2026-11", "amount": "0.00", "purchase_count": 0 },
      { "date": "2026-12", "amount": "300.00", "purchase_count": 1 }
    ]
  },
  "meta": null,
  "errors": null
}
```

الشهر بصيغة `YYYY-MM`. السلسلة اليومية والأسبوعية والشهرية تملأ كل وحدة في النافذة، والفارغ `"0.00"` مع `purchase_count` = 0.

الافتراضي لهذه الثلاثة: آخر 30 يوماً (اليوم و29 يوماً قبله). `from` وحده يمتد حتى اليوم. `to` وحده يبدأ من أقدم عملية شراء مؤكدة في السكن في أو قبل `to`.

## Error Responses

| HTTP | code | sub_code | Arabic message | When |
|---|---|---|---|---|
| 422 | `VALIDATION_ERROR` | `null` | "البيانات المرسلة غير صحيحة." | تاريخ ليس `Y-m-d`، أو `from` بعد `to`، أو `group` / `status` خارج القيم |
| 401 | `UNAUTHENTICATED` | `null` | "يجب تسجيل الدخول أولاً." | بلا رمز |
| 403 | `FORBIDDEN` | `housing_forbidden` | "ليس لديك صلاحية الوصول لهذا السكن." | عضوية غير نشطة |
| 404 | `NOT_FOUND` | `null` | "العنصر المطلوب غير موجود." | ترويسة سكن بلا عضوية |

لا `sub_code` خاص بالتقارير.

## Filters & Pagination

التقارير ليست مرقّمة. لا `per_page`.

| Query | Endpoints | Behavior |
|---|---|---|
| `from`, `to` | الكل | `Y-m-d`. اختياري. `from` ≤ `to` |
| `group` | expenses | `month` أو `week` أو `day` |
| `status` | expenses | `confirmed` أو `draft` أو `all` |

نظرة المصروفات والتصنيفات والأعضاء: الافتراضي كل الزمن. اليومي والأسبوعي والشهري: آخر 30 يوماً.

## Cross-References

- فرق تسويات النظرة عن [المالية](../finance/README.md): تقرير التقارير لقطة؛ `/finance/overview` يفلتر مجموع التسويات بـ `paid_at`.
- مصدر المبالغ: [المشتريات](../purchases/README.md).
- أسماء التصنيفات: [التصنيفات](../categories/README.md).
- [docs/api-error-codes.md](../../api-error-codes.md).

## Gotchas

- النسب والمبالغ نصوص. لا تجمع النسب بأعداد جافاسكربت العائمة ثم تعرضها؛ الخادم جمعها إلى `100.00`.
- `status` في صف العضو نص. للعرض استخدم تسمية الحالة من `lang/ar/enums.php`.
- سلال المصروفات فيها فجوات. سلاسل اليوم والأسبوع والشهر لا فجوات فيها.
- أسبوع قد يبدأ قبل `from`. اعرض تسمية الاثنين كما رجعت.

# التصنيفات API

## Overview

تصنيفات مشتريات السكن (مثل وجبات، مشروبات، حلويات). أي عضو نشط يقرأها. المدير ينشئها ويعدّلها ويعطّلها ويحذفها. تصنيف مستخدم في عناصر شراء لا يُحذف؛ يُعطَّل.

## Base Path

`/api/v1/categories`

## Authentication

Required: `Authorization: Bearer {token}`.

Housing header: `X-Housing-Id: {id}` (required if the user has 2+ housings).

## Endpoints

| Method | Path | Auth | Role | Purpose |
|---|---|---|---|---|
| GET | `/api/v1/categories` | ✅ | أي عضو نشط | قائمة التصنيفات |
| POST | `/api/v1/categories` | ✅ | مدير | إنشاء تصنيف |
| GET | `/api/v1/categories/{category}` | ✅ | أي عضو نشط | تصنيف واحد |
| PUT | `/api/v1/categories/{category}` | ✅ | مدير | تعديل |
| PATCH | `/api/v1/categories/{category}/status` | ✅ | مدير | تفعيل أو تعطيل |
| DELETE | `/api/v1/categories/{category}` | ✅ | مدير | حذف إن لم يُستخدم |

## Request / Response Examples

### قائمة التصنيفات

**Request:**

```http
GET /api/v1/categories?is_active=1&search=وجبات&per_page=20&page=1
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
X-Locale: ar
```

**Response 200:**

```json
{
  "success": true,
  "message": "تم استرجاع التصنيفات.",
  "data": [
    {
      "id": 1,
      "housing_id": 1,
      "name": "وجبات",
      "description": null,
      "icon": null,
      "color": null,
      "is_active": true,
      "created_at": "2026-12-01T08:00:00+00:00",
      "updated_at": "2026-12-01T08:00:00+00:00"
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

الترتيب حسب `name`.

### إنشاء تصنيف

**Request:**

```http
POST /api/v1/categories
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
Content-Type: application/json
X-Locale: ar

{
  "name": "وجبات",
  "description": "أكل اليوم",
  "icon": "utensils",
  "color": "#2F6FED",
  "is_active": true
}
```

`name` مطلوب حتى 100 حرف ويُقصّ من الطرفين. `description` حتى 1000. `icon` حتى 50. `color` حتى 20. `is_active` اختياري وافتراضه `true`. الاسم فريد داخل السكن بدون حساسية لحالة الأحرف.

**Response 201:**

```json
{
  "success": true,
  "message": "تم إنشاء التصنيف بنجاح.",
  "data": {
    "id": 1,
    "housing_id": 1,
    "name": "وجبات",
    "description": "أكل اليوم",
    "icon": "utensils",
    "color": "#2F6FED",
    "is_active": true,
    "created_at": "2026-12-08T15:19:43+00:00",
    "updated_at": "2026-12-08T15:19:43+00:00"
  },
  "meta": null,
  "errors": null
}
```

### تصنيف واحد

**Request:**

```http
GET /api/v1/categories/1
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
X-Locale: ar
```

**Response 200:**

```json
{
  "success": true,
  "message": "تم استرجاع بيانات التصنيف.",
  "data": {
    "id": 1,
    "housing_id": 1,
    "name": "وجبات",
    "description": "أكل اليوم",
    "icon": "utensils",
    "color": "#2F6FED",
    "is_active": true,
    "created_at": "2026-12-01T08:00:00+00:00",
    "updated_at": "2026-12-01T08:00:00+00:00"
  },
  "meta": null,
  "errors": null
}
```

### تعديل تصنيف

**Request:**

```http
PUT /api/v1/categories/1
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
Content-Type: application/json
X-Locale: ar

{
  "name": "وجبات",
  "description": "أكل اليوم",
  "icon": "utensils",
  "color": "#2F6FED",
  "is_active": true
}
```

الحقول اختيارية عند الإرسال الجزئي: `name`, `description`, `icon`, `color`, `is_active`.

**Response 200:**

```json
{
  "success": true,
  "message": "تم تحديث التصنيف بنجاح.",
  "data": {
    "id": 1,
    "housing_id": 1,
    "name": "وجبات",
    "description": "أكل اليوم",
    "icon": "utensils",
    "color": "#2F6FED",
    "is_active": true,
    "created_at": "2026-12-01T08:00:00+00:00",
    "updated_at": "2026-12-08T15:19:43+00:00"
  },
  "meta": null,
  "errors": null
}
```

### تغيير النشاط

**Request:**

```http
PATCH /api/v1/categories/1/status
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
Content-Type: application/json
X-Locale: ar

{ "is_active": false }
```

**Response 200:**

```json
{
  "success": true,
  "message": "تم تحديث حالة التصنيف بنجاح.",
  "data": {
    "id": 1,
    "name": "وجبات",
    "is_active": false,
    "housing_id": 1,
    "description": "أكل اليوم",
    "icon": "utensils",
    "color": "#2F6FED",
    "created_at": "2026-12-01T08:00:00+00:00",
    "updated_at": "2026-12-08T15:19:43+00:00"
  },
  "meta": null,
  "errors": null
}
```

تصنيف غير نشط يبقى في التقارير إذا استُخدم سابقاً، ويرفضه إنشاء عنصر شراء جديد برسالة تحقق على `category_id`. الرسالة: "هذا التصنيف غير نشط ولا يمكن استخدامه في عمليات جديدة."

### حذف تصنيف

**Request:**

```http
DELETE /api/v1/categories/1
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
X-Locale: ar
```

**Response 200:**

```json
{
  "success": true,
  "message": "تم حذف التصنيف بنجاح.",
  "data": null,
  "meta": null,
  "errors": null
}
```

الحذف يرجع 200 وليس 204. `data` تساوي `null`.

## Error Responses

| HTTP | code | sub_code | Arabic message | When |
|---|---|---|---|---|
| 409 | `CONFLICT` | `category_in_use` | "لا يمكن حذف تصنيف مستخدم في عمليات شراء سابقة." | التصنيف مرتبط بعنصر شراء. عطّله |
| 422 | `VALIDATION_ERROR` | `null` | "البيانات المرسلة غير صحيحة." | اسم مكرر أو حقل غير صالح |
| 403 | `FORBIDDEN` | `null` | "ليس لديك صلاحية للقيام بهذا الإجراء." | غير المدير يكتب أو يحذف |
| 404 | `NOT_FOUND` | `null` | "العنصر المطلوب غير موجود." | تصنيف سكن آخر |

## Filters & Pagination

| Query | Behavior |
|---|---|
| `is_active` | قيمة منطقية. عند إرسالها تُصفّى القائمة |
| `search` | `LIKE` على `name` |
| `per_page` | افتراضي 20، والحد 100 |
| `page` | رقم الصفحة |

## Cross-References

- عنصر الشراء يرسل `category_id` لتصنيف نشط في نفس السكن: [المشتريات](../purchases/README.md).
- تقرير التصنيفات: [التقارير](../reports/README.md).
- [docs/api-error-codes.md](../../api-error-codes.md).

## Gotchas

- لا مال في كائن التصنيف. مبالغ التقرير في وحدة التقارير.
- `is_active` قيمة منطقية للعرض والمنطق.
- عند `category_in_use` أخفِ الحذف واعرض التعطيل.
- الاسم المعروض هو `name` كما أدخله السكن. لا تترجم أسماء التصنيفات.

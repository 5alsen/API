# الأعضاء API

## Overview

إدارة أعضاء السكن: إنشاء عضو جديد أو ربط مستخدم موجود، تعديل بياناته ودوره، وتغيير حالته. أي عضو نشط يقرأ القائمة والملف المالي والمعاملات والديون. الإنشاء والتعديل للمدير فقط.

## Base Path

`/api/v1/members`

`GET /api/v1/housing/members` هو نفس فهرس الأعضاء.

## Authentication

Required: `Authorization: Bearer {token}`.

Housing header: `X-Housing-Id: {id}` (required if the user has 2+ housings).

## Endpoints

| Method | Path | Auth | Role | Purpose |
|---|---|---|---|---|
| GET | `/api/v1/members` | ✅ | أي عضو نشط | قائمة الأعضاء |
| GET | `/api/v1/housing/members` | ✅ | أي عضو نشط | نفس القائمة |
| POST | `/api/v1/members` | ✅ | مدير | إنشاء عضو |
| GET | `/api/v1/members/{member}` | ✅ | أي عضو نشط | عضو واحد |
| PUT | `/api/v1/members/{member}` | ✅ | مدير | تعديل البيانات أو الدور أو كلمة المرور |
| PATCH | `/api/v1/members/{member}/status` | ✅ | مدير | تغيير الحالة |
| GET | `/api/v1/members/{member}/financial-profile` | ✅ | أي عضو نشط | الملف المالي |
| GET | `/api/v1/members/{member}/transactions` | ✅ | أي عضو نشط | سجل المعاملات |
| GET | `/api/v1/members/{member}/debts` | ✅ | أي عضو نشط | ما له وما عليه |

## Request / Response Examples

شكل العضو في القراءة:

```json
{
  "id": 4,
  "housing_id": 1,
  "user_id": 4,
  "display_name": "محمود",
  "role": "member",
  "status": "active",
  "joined_at": "2026-12-01T08:00:00+00:00",
  "left_at": null,
  "user": {
    "id": 4,
    "name": "محمود حسن",
    "username": "mahmoud",
    "is_active": true,
    "last_login_at": null
  }
}
```

`role`: `admin` أو `member`. `status`: `active` أو `inactive` أو `left`. كلاهما نص، وليس `{value, label}`.

### قائمة الأعضاء

**Request:**

```http
GET /api/v1/members?status=active&role=member&search=محمود&per_page=20&page=1
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
X-Locale: ar
```

**Response 200:**

```json
{
  "success": true,
  "message": "تم استرجاع الأعضاء.",
  "data": [],
  "meta": {
    "current_page": 1,
    "per_page": 20,
    "total": 0,
    "last_page": 1,
    "from": null,
    "to": null
  },
  "errors": null
}
```

الترتيب حسب `display_name` تصاعدياً. `data` مصفوفة من شكل العضو أعلاه، ومعها `user`.

### إنشاء عضو

**Request:**

```http
POST /api/v1/members
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
Content-Type: application/json
X-Locale: ar

{
  "name": "محمود حسن",
  "username": "mahmoud",
  "password": "secret-pass",
  "display_name": "محمود",
  "role": "member",
  "is_active": true
}
```

لإنشاء مستخدم جديد: `name` و`username` و`password` مطلوبة، و`user_id` ممنوع. `username` من 3 إلى 50، `alpha_dash`، فريد، ويُحفظ بأحرف صغيرة. `password` من 8 إلى 255. `role` اختياري وافتراضه `member`.

لربط مستخدم موجود أرسل `user_id` فقط. وجود `user_id` يمنع `username` و`name` و`password`.

**Response 201:**

```json
{
  "success": true,
  "message": "تم إنشاء العضو بنجاح.",
  "data": {
    "id": 4,
    "housing_id": 1,
    "user_id": 4,
    "display_name": "محمود",
    "role": "member",
    "status": "active",
    "joined_at": "2026-12-08T15:19:43+00:00",
    "left_at": null,
    "user": {
      "id": 4,
      "name": "محمود حسن",
      "username": "mahmoud",
      "is_active": true,
      "last_login_at": null
    }
  },
  "meta": null,
  "errors": null
}
```

العضو يُنشأ بحالة `active`.

### عضو واحد

**Request:**

```http
GET /api/v1/members/4
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
X-Locale: ar
```

**Response 200:**

```json
{
  "success": true,
  "message": "تم استرجاع بيانات العضو.",
  "data": {
    "id": 4,
    "housing_id": 1,
    "user_id": 4,
    "display_name": "محمود",
    "role": "member",
    "status": "active",
    "joined_at": "2026-12-01T08:00:00+00:00",
    "left_at": null,
    "user": {
      "id": 4,
      "name": "محمود حسن",
      "username": "mahmoud",
      "is_active": true,
      "last_login_at": null
    }
  },
  "meta": null,
  "errors": null
}
```

### تعديل عضو

**Request:**

```http
PUT /api/v1/members/4
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
Content-Type: application/json
X-Locale: ar

{
  "display_name": "محمود",
  "role": "member",
  "name": "محمود حسن",
  "username": "mahmoud",
  "is_active": true
}
```

كل الحقول اختيارية: `name`, `username`, `display_name`, `role`, `is_active`, `password`.

**Response 200:**

```json
{
  "success": true,
  "message": "تم تحديث بيانات العضو بنجاح.",
  "data": {
    "id": 4,
    "display_name": "محمود",
    "role": "member",
    "status": "active",
    "user": { "id": 4, "name": "محمود حسن", "username": "mahmoud", "is_active": true, "last_login_at": null }
  },
  "meta": null,
  "errors": null
}
```

تعطيل المستخدم (`is_active: false`) أو تعيين كلمة مرور جديدة يحذف رموز ذلك المستخدم. يجب أن يبقى مدير نشط واحد على الأقل.

### تغيير الحالة

**Request:**

```http
PATCH /api/v1/members/4/status
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
Content-Type: application/json
X-Locale: ar

{ "status": "left" }
```

`status` مطلوب: `active` أو `inactive` أو `left`.

**Response 200:**

```json
{
  "success": true,
  "message": "تم تحديث حالة العضو بنجاح.",
  "data": {
    "id": 4,
    "display_name": "محمود",
    "role": "member",
    "status": "left",
    "left_at": "2026-12-08T15:19:43+00:00",
    "user": { "id": 4, "is_active": true }
  },
  "meta": null,
  "errors": null
}
```

`left` يملأ `left_at` إن كان فارغاً. العودة إلى `active` تمسح `left_at`.

### الملف المالي

**Request:**

```http
GET /api/v1/members/4/financial-profile
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
X-Locale: ar
```

**Response 200:**

```json
{
  "success": true,
  "message": "تم استرجاع الملف المالي للعضو.",
  "data": {
    "member_id": 4,
    "display_name": "محمود",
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
        "counterparty": { "id": 1, "display_name": "أحمد" },
        "amount": "16.66",
        "direction": "payable"
      }
    ]
  },
  "meta": null,
  "errors": null
}
```

`net_balance` = المدفوع − المستهلك من المشتريات المؤكدة فقط. التسويات لا تغيّره. `total_payables` و`total_receivables` هما الدين القائم بعد التسويات المؤكدة. `direction` هو `payable` أو `receivable`. المبالغ نصوص.

تفاصيل الحساب: [docs/finance-api.md](../../finance-api.md).

### المعاملات

**Request:**

```http
GET /api/v1/members/4/transactions?type=settlement&from=2026-12-01&to=2026-12-31&per_page=20&page=1
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
X-Locale: ar
```

**Response 200:**

```json
{
  "success": true,
  "message": "تم استرجاع المعاملات.",
  "data": [
    {
      "type": "contribution",
      "purchase_id": 5,
      "purchase_title": "مشتريات الجمعة",
      "amount": "100.00",
      "date": "2026-12-01T10:00:00+00:00"
    },
    {
      "type": "consumption",
      "purchase_id": 5,
      "item_id": 3,
      "product_name": "حلويات",
      "amount": "33.33",
      "date": "2026-12-01T10:00:00+00:00"
    },
    {
      "type": "settlement_paid",
      "settlement_id": 2,
      "counterparty": { "id": 1, "display_name": "أحمد" },
      "amount": "16.66",
      "date": "2026-12-01T10:00:00+00:00"
    },
    {
      "type": "settlement_received",
      "settlement_id": 2,
      "counterparty": { "id": 4, "display_name": "محمود" },
      "amount": "16.66",
      "date": "2026-12-01T10:00:00+00:00"
    }
  ],
  "meta": {
    "current_page": 1,
    "per_page": 20,
    "total": 4,
    "last_page": 1,
    "from": 1,
    "to": 4
  },
  "errors": null
}
```

القائمة مدموجة ومرتبة بالتاريخ تنازلياً ثم تُقسَّم صفحات. مشتريات مؤكدة فقط، وتسويات مؤكدة فقط. `type=contribution` أو `consumption` أو `settlement`. قيمة `settlement` ترجع الاتجاهين `settlement_paid` و`settlement_received`. تاريخ الشراء من `purchased_at` وتاريخ التسوية من `paid_at`.

### ديون العضو

**Request:**

```http
GET /api/v1/members/4/debts
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
X-Locale: ar
```

**Response 200:**

```json
{
  "success": true,
  "message": "تم استرجاع ديون العضو.",
  "data": {
    "receivables_from": [],
    "payables_to": [
      {
        "counterparty": { "id": 1, "display_name": "أحمد" },
        "amount": "16.66",
        "direction": "payable"
      }
    ]
  },
  "meta": null,
  "errors": null
}
```

بلا ترقيم صفحات. الزوج المسدَّد بالكامل لا يظهر.

## Error Responses

| HTTP | code | sub_code | Arabic message | When |
|---|---|---|---|---|
| 422 | `BUSINESS_RULE_VIOLATION` | `last_admin` | "لا يمكن تعطيل آخر مدير في السكن." | تعديل أو تغيير حالة يُبقي السكن بلا مدير نشط |
| 422 | `BUSINESS_RULE_VIOLATION` | `invalid_member` | "العضو غير موجود." | العضو خارج السكن في فحص الأهلية |
| 422 | `BUSINESS_RULE_VIOLATION` | `inactive_member` | "هذا العضو غير نشط ولا يمكن استخدامه في عمليات جديدة." | عضو غير نشط أو غادر في عملية جديدة |
| 422 | `VALIDATION_ERROR` | `null` | "البيانات المرسلة غير صحيحة." | فلتر `status` أو `role` غير معروف، أو اسم مستخدم مكرر، أو المستخدم عضو مسبقاً |
| 403 | `FORBIDDEN` | `null` | "ليس لديك صلاحية للقيام بهذا الإجراء." | غير المدير ينشئ أو يعدّل |
| 404 | `NOT_FOUND` | `null` | "العنصر المطلوب غير موجود." | عضو في سكن آخر أو غير موجود |
| 401 | `UNAUTHENTICATED` | `null` | "يجب تسجيل الدخول أولاً." | بلا رمز |

قراءة ملف عضو في سكن آخر هي 404. لا تضف هذه الوحدة `sub_code` خاصاً للقراءة.

## Filters & Pagination

| Query | Applies to | Behavior |
|---|---|---|
| `status` | القائمة | `active` أو `inactive` أو `left` |
| `role` | القائمة | `admin` أو `member` |
| `search` | القائمة | تطابق `LIKE` على الاسم المعروض واسم المستخدم والاسم |
| `type` | المعاملات | `contribution` أو `consumption` أو `settlement` |
| `from`, `to` | المعاملات | `Y-m-d`. `from` في أو قبل `to` |
| `per_page` | القائمة والمعاملات | افتراضي 20. أقل من 1 أو غير رقمي يصبح 20. فوق 100 يصبح 100 |
| `page` | القائمة والمعاملات | رقم الصفحة، والحد الأدنى 1 |

الملف المالي وديون العضو بلا صفحات.

## Cross-References

- [المالية](../finance/README.md) و[docs/finance-api.md](../../finance-api.md) لمعنى الصافي والدين.
- [المشتريات](../purchases/README.md): العضو غير النشط لا يدخل مسودة جديدة.
- [التسويات](../settlements/README.md): الدفع من عضو إلى عضو.
- [التقارير](../reports/README.md): صف الأعضاء في التقرير شكل مختلف (مجاميع الفترة).

## Gotchas

- المبالغ نصوص بخانتين. `net_balance` قد يكون سالباً مثل `"-33.33"`. لا تحوّله إلى `number`.
- `status` و`role` على العضو والملف المالي نصوص. قارن `active` و`admin` في المنطق. للعرض استخدم تسميات `lang/ar/enums.php` ولا تخترع تسميات أخرى.
- إخفاء أزرار التعديل عن غير المدير. الخادم يرجع 403.
- لا تعطّل آخر مدير: اعرض تحذيراً قبل الإرسال، وعالج `last_admin` إن رجع.
- تغيير كلمة المرور أو تعطيل الحساب من هنا يُسقط جلسة ذلك العضو فوراً.

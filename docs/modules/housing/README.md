# السكن API

## Overview

قراءة السكن الحالي الذي يعمل عليه المستخدم، وقائمة أعضائه، وإعدادات المال والتقريب التي يجب أن تتبعها الواجهة. لا يوجد إنشاء أو تعديل للسكن من هذه المسارات.

## Base Path

`/api/v1/housing`

## Authentication

Required: `Authorization: Bearer {token}`.

Housing header: `X-Housing-Id: {id}` (required if the user has 2+ housings).

أرسل `X-Locale: ar` (الافتراضي) أو `en`.

## Endpoints

| Method | Path | Auth | Role | Purpose |
|---|---|---|---|---|
| GET | `/api/v1/housing` | ✅ | أي عضو نشط | بيانات السكن الحالي |
| GET | `/api/v1/housing/members` | ✅ | أي عضو نشط | أعضاء السكن. نفس `GET /api/v1/members` |
| GET | `/api/v1/housing/settings` | ✅ | أي عضو نشط | العملة ومقاييس التقريب |

## Request / Response Examples

### بيانات السكن

**Request:**

```http
GET /api/v1/housing
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
X-Locale: ar
```

**Response 200:**

```json
{
  "success": true,
  "message": "تم استرجاع بيانات السكن.",
  "data": {
    "id": 1,
    "name": "سكن الجامعة",
    "description": "الدور الثاني",
    "created_by": 1,
    "created_at": "2026-12-01T08:00:00+00:00",
    "updated_at": "2026-12-01T08:00:00+00:00"
  },
  "meta": null,
  "errors": null
}
```

### أعضاء السكن

**Request:**

```http
GET /api/v1/housing/members?per_page=20&page=1
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
X-Locale: ar
```

**Response 200:**

```json
{
  "success": true,
  "message": "تم استرجاع الأعضاء.",
  "data": [
    {
      "id": 1,
      "housing_id": 1,
      "user_id": 1,
      "display_name": "أحمد",
      "role": "admin",
      "status": "active",
      "joined_at": "2026-12-01T08:00:00+00:00",
      "left_at": null,
      "user": {
        "id": 1,
        "name": "أحمد",
        "username": "ahmed",
        "is_active": true,
        "last_login_at": "2026-12-08T15:19:43+00:00"
      }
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

الفلاتر والترتيب موثّقة في [الأعضاء](../members/README.md).

### إعدادات السكن

**Request:**

```http
GET /api/v1/housing/settings
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
X-Locale: ar
```

**Response 200:**

```json
{
  "success": true,
  "message": "تم استرجاع إعدادات السكن.",
  "data": {
    "housing_id": 1,
    "currency": "EGP",
    "money_scale": 2,
    "quantity_scale": 3,
    "rounding": "half_away_from_zero",
    "equal_split": "largest_remainder_by_member_id",
    "debt_allocation": "greedy_member_id_ascending_per_purchase"
  },
  "meta": null,
  "errors": null
}
```

اعرض العملة من `currency`. المبالغ تبقى نصوصاً بخانتين. الكمية حتى ثلاث خانات. التقسيم المتساوي يوزع المتبقي بالقروش على الأعضاء مرتبين بمعرّف العضو تصاعدياً.

## Error Responses

| HTTP | code | sub_code | Arabic message | When |
|---|---|---|---|---|
| 403 | `FORBIDDEN` | `housing_required` | "أنت غير مرتبط بأي سكن." | المستخدم بلا عضوية |
| 409 | `CONFLICT` | `housing_required` | "لديك أكثر من سكن. يرجى تحديد السكن المطلوب." | أكثر من سكن ولم يُرسل `X-Housing-Id` |
| 403 | `FORBIDDEN` | `housing_forbidden` | "ليس لديك صلاحية الوصول لهذا السكن." | العضوية في هذا السكن غير نشطة أو غادر |
| 404 | `NOT_FOUND` | `null` | "العنصر المطلوب غير موجود." | `X-Housing-Id` لسكن لا ينتمي إليه المستخدم |
| 401 | `UNAUTHENTICATED` | `null` | "يجب تسجيل الدخول أولاً." | بلا رمز |
| 403 | `FORBIDDEN` | `inactive_account` | "هذا الحساب غير نشط. يرجى التواصل مع مدير السكن." | الحساب نفسه غير نشط |

سجل في سكن آخر يرجع 404 وليس 403، حتى لا يكشف وجوده.

## Filters & Pagination

`GET /housing/members` قائمة مرقّمة. الافتراضي `per_page=20` والحد 100. باقي الفلاتر في صفحة الأعضاء.

`GET /housing` و`GET /housing/settings` بلا صفحات.

## Cross-References

- [الأعضاء](../members/README.md) لنفس قائمة الأعضاء ولإنشاء العضو.
- [المالية](../finance/README.md) تستخدم `money_scale` و`currency`.
- [docs/api-error-codes.md](../../api-error-codes.md).

## Gotchas

- لا يوجد `status.value` على السكن. الاسم للعرض هو `name`.
- مع عضوية واحدة لا يلزم إرسال `X-Housing-Id`. مع عضويتين أو أكثر الطلب يفشل بـ 409 حتى يُرسل الترويسة.
- ترويسة لسكن بلا عضوية هي 404.

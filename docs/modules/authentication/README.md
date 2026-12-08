# المصادقة API

## Overview

تسجيل الدخول والخروج، قراءة المستخدم الحالي، وتغيير كلمة المرور. الدخول يصدر رمز Bearer. تغيير كلمة المرور يحذف كل الرموز السابقة ويرجع رمزاً جديداً في نفس الاستجابة.

## Base Path

`/api/v1/auth`

## Authentication

`POST /login` عام ولا يحتاج رمزاً ولا `X-Housing-Id`.

باقي المسارات تتطلب `Authorization: Bearer {token}` وحساباً نشطاً. لا يُرسل `X-Housing-Id` على مسارات المصادقة.

أرسل `X-Locale: ar` (الافتراضي) أو `en`.

## Endpoints

| Method | Path | Auth | Role | Purpose |
|---|---|---|---|---|
| POST | `/api/v1/auth/login` | — | عام | إصدار رمز وبيانات المستخدم |
| POST | `/api/v1/auth/logout` | ✅ | أي حساب نشط | إبطال الرمز الحالي |
| GET | `/api/v1/auth/me` | ✅ | أي حساب نشط | المستخدم الحالي وعضوياته |
| PUT | `/api/v1/auth/change-password` | ✅ | أي حساب نشط | تغيير كلمة المرور وإصدار رمز جديد |

## Request / Response Examples

### تسجيل الدخول

**Request:**

```http
POST /api/v1/auth/login
Content-Type: application/json
X-Locale: ar

{
  "username": "ahmed",
  "password": "secret-pass"
}
```

`username` مطلوب، حتى 50 حرفاً، ويُحوَّل إلى أحرف صغيرة مع حذف المسافات. `password` مطلوب.

**Response 200:**

```json
{
  "success": true,
  "message": "تمت العملية بنجاح.",
  "data": {
    "token": "1|plain-text-token",
    "token_type": "Bearer",
    "user": {
      "id": 1,
      "name": "أحمد",
      "username": "ahmed",
      "is_active": true,
      "last_login_at": "2026-12-08T15:19:43+00:00",
      "memberships": [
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
          },
          "housing": {
            "id": 1,
            "name": "سكن الجامعة",
            "description": null,
            "created_by": 1,
            "created_at": "2026-12-01T08:00:00+00:00",
            "updated_at": "2026-12-01T08:00:00+00:00"
          }
        }
      ]
    }
  },
  "meta": null,
  "errors": null
}
```

احفظ `data.token`. إذا كانت `memberships` عضوية واحدة فالسكن يُستنتج لاحقاً. إذا كانت اثنتين أو أكثر فأرسل `X-Housing-Id` في كل طلب بعد الدخول.

`role` و`status` هنا نصان (`admin` / `member` و`active` / `inactive` / `left`)، وليسا كائناً `{value, label}`.

### تسجيل الخروج

**Request:**

```http
POST /api/v1/auth/logout
Authorization: Bearer {{token}}
X-Locale: ar
```

**Response 200:**

```json
{
  "success": true,
  "message": "تم تسجيل الخروج بنجاح.",
  "data": null,
  "meta": null,
  "errors": null
}
```

يُحذف الرمز الحالي فقط. امسح الرمز من التخزين الآمن.

### المستخدم الحالي

**Request:**

```http
GET /api/v1/auth/me
Authorization: Bearer {{token}}
X-Locale: ar
```

**Response 200:**

```json
{
  "success": true,
  "message": "تم استرجاع بيانات المستخدم الحالي.",
  "data": {
    "id": 1,
    "name": "أحمد",
    "username": "ahmed",
    "is_active": true,
    "last_login_at": "2026-12-08T15:19:43+00:00",
    "memberships": []
  },
  "meta": null,
  "errors": null
}
```

شكل `data` هو كائن المستخدم نفسه (بدون غلاف `token`). `memberships` تُحمَّل مع السكن.

### تغيير كلمة المرور

**Request:**

```http
PUT /api/v1/auth/change-password
Authorization: Bearer {{token}}
Content-Type: application/json
X-Locale: ar

{
  "current_password": "secret-pass",
  "password": "new-secret-1",
  "password_confirmation": "new-secret-1"
}
```

`password` من 8 إلى 255 حرفاً ويجب أن يطابق `password_confirmation`.

**Response 200:**

```json
{
  "success": true,
  "message": "تم تغيير كلمة المرور بنجاح. يرجى تسجيل الدخول مرة أخرى.",
  "data": {
    "token": "2|new-plain-text-token",
    "token_type": "Bearer",
    "user": {
      "id": 1,
      "name": "أحمد",
      "username": "ahmed",
      "is_active": true,
      "last_login_at": "2026-12-08T15:19:43+00:00",
      "memberships": []
    }
  },
  "meta": null,
  "errors": null
}
```

الخادم يحذف كل الرموز ثم يرجع رمزاً جديداً. استبدل الرمز المخزن بقيمة `data.token`. الرمز القديم لم يعد صالحاً.

## Error Responses

| HTTP | code | sub_code | Arabic message | When |
|---|---|---|---|---|
| 401 | `UNAUTHENTICATED` | `invalid_credentials` | "بيانات الدخول غير صحيحة." | اسم المستخدم أو كلمة المرور غير مطابقة |
| 403 | `FORBIDDEN` | `inactive_account` | "هذا الحساب غير نشط. يرجى التواصل مع مدير السكن." | الحساب موجود وكلمة المرور صحيحة والحساب غير نشط، أو الرمز لحساب عُطّل |
| 401 | `UNAUTHENTICATED` | `null` | "يجب تسجيل الدخول أولاً." | لا يوجد رمز أو الرمز ملغى |
| 422 | `VALIDATION_ERROR` | `null` | "البيانات المرسلة غير صحيحة." | حقول ناقصة، أو كلمة المرور الحالية خطأ (`errors.current_password` = "كلمة المرور الحالية غير صحيحة.")، أو التأكيد غير مطابق |
| 429 | `RATE_LIMITED` | `null` | "عدد كبير من الطلبات. يرجى المحاولة بعد قليل." | تجاوز حد الدخول أو حد الـ API |

حد الدخول: 10 طلبات في الدقيقة لكل `username` مع عنوان IP. حد المجموعة: 60 طلباً في الدقيقة لكل مستخدم أو IP.

## Filters & Pagination

لا توجد قوائم في هذه الوحدة.

## Cross-References

- بعد الدخول، اختر السكن عبر [السكن](../housing/README.md).
- عضويات المستخدم هي نفس شكل [الأعضاء](../members/README.md).
- رموز الخطأ: [docs/api-error-codes.md](../../api-error-codes.md).

## Gotchas

- المال غير موجود في هذه الوحدة.
- `role` و`status` في العضوية نصان. استخدم القيمة للمنطق. تسميات العرض في `lang/ar/enums.php`: مدير، عضو، نشط، غير نشط، غادر.
- لا تخزن الرمز في `localStorage` في الإنتاج.
- تغيير كلمة مرور عضو من شاشة المدير (وحدة الأعضاء) يحذف رموز ذلك العضو ولا يرجع رمزاً جديداً له. مسار `change-password` هو الاستثناء الذي يرجع رمزاً.

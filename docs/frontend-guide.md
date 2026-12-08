# دليل الواجهة الأمامية

## 1. Overview

5alsen واجهة عربية لإدارة مصروفات سكن مشترك: الأعضاء يسجّلون مسودات الشراء، والمدير يؤكدها فيُحسب من دفع ومن استهلك، ثم تُسدَّد الديون بتسويات. الجمهور أعضاء السكن ومديره على شبكة محلية. الخادم مصدر نصوص الرسائل والتسميات. اللغة الافتراضية `ar`.

هذه الصفحة العقد المشترك. تفاصيل كل مسار في [docs/modules/README.md](modules/README.md). فهرس الأخطاء في [docs/api-error-codes.md](api-error-codes.md).

## 2. Authentication Flow

1. `POST /api/v1/auth/login` بجسم `{ "username", "password" }`.
2. احفظ `data.token` في تخزين آمن. لا تستخدم `localStorage` في الإنتاج.
3. أرفق `Authorization: Bearer {token}` في كل طلب بعد الدخول.
4. أرفق `X-Housing-Id: {id}` عندما يكون للمستخدم سكنان أو أكثر. مع سكن واحد يستنتج الخادم السكن.
5. أرفق `X-Locale: ar` (الافتراضي) أو `en`.
6. `POST /api/v1/auth/logout` يبطل الرمز الحالي على الخادم. امسح الرمز محلياً.
7. `PUT /api/v1/auth/change-password` يحذف كل رموز المستخدم ويرجع رمزاً جديداً في `data.token`. استبدل الرمز المخزن فوراً. الرمز الذي أرسل الطلب لم يعد صالحاً. إن أُهمل جسم الاستجابة يجب تسجيل الدخول من جديد.
8. تعطيل الحساب أو تعيين كلمة مرور من شاشة المدير يحذف رموز ذلك العضو ولا يرجع رمزاً بديلاً له.

`GET /api/v1/auth/me` يعيد المستخدم و`memberships`. ابنِ منها مبدّل السكن.

## 3. Envelope Contract

النجاح بلا ترقيم صفحات:

```json
{
  "success": true,
  "message": "تم استرجاع بيانات السكن.",
  "data": {},
  "meta": null,
  "errors": null
}
```

الإنشاء نفس الشكل مع HTTP 201. الحذف HTTP 200 و`data` تساوي `null`. نجاح القراءة والكتابة لا يرسل `code` ولا `sub_code`.

القائمة المرقّمة:

```json
{
  "success": true,
  "message": "تم استرجاع الأعضاء.",
  "data": [],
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

الخطأ:

```json
{
  "success": false,
  "message": "لا يمكن تعطيل آخر مدير في السكن.",
  "data": null,
  "meta": null,
  "errors": null,
  "code": "BUSINESS_RULE_VIOLATION",
  "sub_code": "last_admin"
}
```

تحقق الحقول يضع الرسائل في `errors` ويبقي `sub_code` مساوياً `null`:

```json
{
  "success": false,
  "message": "البيانات المرسلة غير صحيحة.",
  "data": null,
  "meta": null,
  "errors": {
    "current_password": ["كلمة المرور الحالية غير صحيحة."]
  },
  "code": "VALIDATION_ERROR",
  "sub_code": null
}
```

`code` و`sub_code` عقد ثابت للتفرع. `message` نص عرض جاهز للغة الطلب. لا تترجم `message` في الواجهة ولا تتفرع على نصه.

| code | HTTP |
|---|---|
| `VALIDATION_ERROR` | 422 |
| `BUSINESS_RULE_VIOLATION` | 422 |
| `UNAUTHENTICATED` | 401 |
| `FORBIDDEN` | 403 |
| `NOT_FOUND` | 404 |
| `METHOD_NOT_ALLOWED` | 405 |
| `CONFLICT` | 409 |
| `UNSUPPORTED_MEDIA_TYPE` | 415 |
| `RATE_LIMITED` | 429 |
| `SERVER_ERROR` | 500 |

## 4. Error Handling Pattern (Angular example)

```typescript
this.http.post<ApiResponse<Purchase>>('/api/v1/purchases', body).subscribe({
  next: (res) => {
    if (res.success) {
      this.toast.success(res.message);
    }
  },
  error: (err: HttpErrorResponse) => {
    const body: ApiErrorResponse = err.error;
    switch (body.code) {
      case 'UNAUTHENTICATED':
        this.auth.logout();
        break;
      case 'FORBIDDEN':
        this.toast.error(body.message);
        break;
      case 'VALIDATION_ERROR':
        this.form.setErrors(body.errors);
        break;
      case 'BUSINESS_RULE_VIOLATION':
        this.handleBusinessRule(body.sub_code, body.message);
        break;
      case 'NOT_FOUND':
        this.router.navigate(['/404']);
        break;
      case 'RATE_LIMITED':
        this.toast.warn('انتظر قليلاً');
        break;
      default:
        this.toast.error(body.message);
    }
  },
});
```

`CONFLICT` مع `sub_code = housing_required` يفتح اختيار السكن ولا يُعامل كخطأ تحقق. `CONFLICT` مع `category_in_use` يعرض التعطيل بدل الحذف.

أنواع مقترحة:

```typescript
interface ApiResponse<T> {
  success: true;
  message: string;
  data: T;
  meta: PaginationMeta | null;
  errors: null;
}

interface ApiErrorResponse {
  success: false;
  message: string;
  data: null;
  meta: null;
  errors: Record<string, string[]> | null;
  code: string;
  sub_code: string | null;
}
```

## 5. sub_code → UI Action Mapping

24 رمزاً يرجعها الخادم اليوم، وصف واحد لـ `payment_exceeds_total` لأنه موثّق وغير مُرجَع. المجموع 25 صفاً.

| sub_code | Recommended UI |
|---|---|
| `invalid_credentials` | أظهر "بيانات الدخول غير صحيحة." تحت حقل كلمة المرور. لا تفصح إن كان اسم المستخدم موجوداً |
| `inactive_account` | نافذة: "تواصل مع مدير السكن" بالنص "هذا الحساب غير نشط. يرجى التواصل مع مدير السكن." ثم امسح الرمز |
| `housing_required` | 403: شاشة "أنت غير مرتبط بأي سكن." 409: افتح اختيار السكن وأعد الطلب مع `X-Housing-Id` بعد "لديك أكثر من سكن. يرجى تحديد السكن المطلوب." |
| `housing_forbidden` | نافذة: العضوية في هذا السكن غير نشطة. لا تعرض بيانات السكن |
| `purchase_not_draft` | تنبيه ثم أعد جلب الشراء. أخفِ التعديل والحذف وقدّم "إلغاء ثم مسودة جديدة" إن كانت الحالة مؤكدة |
| `purchase_not_confirmed` | تنبيه. أعد جلب الشراء. زر الإلغاء يظهر فقط لـ `status.value === "confirmed"` |
| `purchase_empty` | تنبيه ووجّه المستخدم إلى إضافة عنصر قبل التأكيد |
| `item_total_mismatch` | تنبيه بالرسالة (فيها اسم العنصر). أعد فتح المسودة. لا تعِد حساب الإجمالي محلياً وتتجاهل الخادم |
| `total_mismatch` | تنبيه ثم أعد جلب الشراء. الخادم هو مصدر `total_amount` |
| `item_without_participants` | ظلّل العنصر المذكور في الرسالة واطلب مشاركاً |
| `shares_mismatch` | ظلّل حصص العنصر. اعرض مجموع الحصص مقابل `total_price` بنصوص عشرية |
| `purchase_without_payments` | تنبيه واطلب مساهمة واحدة على الأقل |
| `payments_mismatch` | ظلّل مجموع المساهمات مقابل `total_amount` |
| `cross_housing_member` | تنبيه. أعد تحميل الأعضاء من السكن الحالي |
| `inactive_member_in_purchase` | تنبيه. أزل العضو غير النشط من المساهمين والمشاركين |
| `last_admin` | تنبيه تحذيري "لا يمكن تعطيل آخر مدير في السكن." أبقِ النموذج دون إغلاق |
| `invalid_member` | تنبيه "العضو غير موجود." حدّث قائمة الأعضاء |
| `inactive_member` | عطّل اختيار هذا العضو في النماذج الجديدة وأظهر "هذا العضو غير نشط ولا يمكن استخدامه في عمليات جديدة." |
| `category_in_use` | أخفِ الحذف واعرض تعطيل التصنيف. الرسالة: "لا يمكن حذف تصنيف مستخدم في عمليات شراء سابقة." |
| `settlement_same_member` | خطأ على `to_member_id`: الطرفان مختلفان |
| `settlement_exceeds_debt` | ظلّل حقل المبلغ مع تنبيه "المبلغ يتجاوز الدين المستحق." أعد قراءة الدين القائم |
| `settlement_not_pending` | تنبيه ثم أعد جلب التسوية. أخفِ التأكيد إن لم تكن `pending` |
| `settlement_not_cancellable` | تنبيه. الحالة `cancelled` نهائية |
| `inactive_member_in_settlement` | تنبيه. لا تختر إلا أعضاء `active` |
| `payment_exceeds_total` | غير مُرجَع. لا تتفرع عليه. التأكيد يستخدم `payments_mismatch` |

`sub_code` يساوي `null` مع `VALIDATION_ERROR` و`UNAUTHENTICATED` (بلا رمز) و`FORBIDDEN` الناتج عن الصلاحية و`NOT_FOUND` و`SERVER_ERROR`. تكرار عضو في مساهمة أو مشاركة يرجع `VALIDATION_ERROR` على `member_id`، لا `sub_code`.

## 6. Pagination Pattern

اقرأ `meta.current_page` و`meta.last_page` و`meta.per_page` و`meta.total`. `from` و`to` قد يكونان `null` في صفحة فارغة.

أرسل `per_page` صراحة إن لم ترد الافتراضي 20. القيمة فوق 100 تُقص إلى 100. القيمة أقل من 1 أو غير الرقمية تصبح 20.

ترقيم صفحات Angular:

```typescript
load(page: number): void {
  this.http.get<ApiResponse<Member[]>>('/api/v1/members', {
    params: { page, per_page: 20 },
  }).subscribe((res) => {
    this.rows = res.data;
    this.meta = res.meta;
  });
}
```

"تحميل المزيد" يلصق `data` طالما `meta.current_page < meta.last_page`. الترقيم المرقّم يستبدل `data` ويرسم الصفحات من `1` إلى `meta.last_page`.

القوائم المرقّمة: الأعضاء، التصنيفات، المشتريات، مساهمات الشراء، مشاركو العنصر، التسويات، ديون المالية، معاملات العضو.

بلا ترقيم: السكن وإعداداته، الأرصدة، أرصدة الأعضاء المفصّلة، ديون عضو واحد، الملف المالي، كل التقارير.

## 7. Money Handling

الخادم يرسل المال نصاً بخانتين دائماً (`"300.00"` و`"-33.33"`). لا تخزّنه `number`.

اعرضه بـ `CurrencyPipe` أو `DecimalPipe` مع `EGP` من `GET /api/v1/housing/settings` (`currency`).

الجمع في نموذج (مجموع حي) يستخدم مكتبة عشرية، لا أعداد جافاسكربت العائمة:

```typescript
import Decimal from 'decimal.js';

const total = items.reduce(
  (acc, item) => acc.plus(new Decimal(item.total_price)),
  new Decimal(0),
);
this.total = total.toFixed(2); // "300.00"
```

عند الإرجاع أرسل نصاً: `{ "amount": "300.00" }`. الكمية نص حتى ثلاث خانات (`"2.500"`).

حقل مال رقمي في الاستجابة خلل في الخادم. أبلغ عنه.

## 8. Date Handling

التواريخ الزمنية ISO 8601 بالتوقيت العالمي: `"2026-12-08T15:19:43+00:00"`.

اعرضها بالتوقيت المحلي. الافتراضي `Africa/Cairo`.

```html
{{ purchasedAt | date:'medium':'Africa/Cairo':'ar' }}
```

فلاتر `from` و`to` تُرسل `Y-m-d` بلا وقت.

الطابع الأساسي لكل مورد:

| المورد | الطابع |
|---|---|
| الشراء | `purchased_at` للحدث، و`confirmed_at` / `cancelled_at` / `created_at` للحالة |
| التسوية | `paid_at` للحدث، و`confirmed_at` / `cancelled_at` |
| العضو | `joined_at` و`left_at` |
| التصنيف والسكن | `created_at` |

معاملة العضو تضع تاريخ الشراء أو تاريخ دفع التسوية في `date`.

## 9. Enum Pattern

حيث يرجع الخادم كائناً:

```json
{ "value": "draft", "label": "مسودة" }
```

`value` للمنطق والمسارات. `label` للعرض وهو مترجم من الخادم. لا تثبّت التسمية في الواجهة.

هذا الشكل على `status` في الشراء (`draft` / `confirmed` / `cancelled` → مسودة / مؤكد / ملغي) وفي التسوية (`pending` / `confirmed` / `cancelled` → قيد الانتظار / مؤكد / ملغي).

حقول ما زالت نصاً خالصاً: `role` (`admin` / `member`) و`status` على العضو والملف المالي وصف تقرير الأعضاء (`active` / `inactive` / `left`). قارن النص في المنطق. إن احتجت تسمية عرض قبل أن يرجع الخادم `{value, label}` فالتسميات المقابلة في الكتالوج: مدير، عضو، نشط، غير نشط، غادر. لا تخترع غيرها.

`direction` في الدين نص: `payable` أو `receivable`. `type` في المعاملة: `contribution` أو `consumption` أو `settlement_paid` أو `settlement_received`.

`activity_action` في `lang/ar/enums.php` فارغ حتى الجزء 2. لا تعرض تسميات أنشطة مخترعة.

## 10. Localization

الخادم مصدر رسائل `message` وأخطاء الحقول. لا تنسخ الجمل إلى ملفات ترجمة الواجهة.

`X-Locale: ar` هو الافتراضي. `X-Locale: en` للإنجليزية. لغة التطبيق الافتراضية على الخادم `ar`.

ترجمة الواجهة تقتصر على ما لا يأتي من الخادم: القائمة، الأزرار، عناوين الصفحات.

```html
<html dir="rtl" lang="ar">
```

بدّل إلى `dir="ltr"` و`lang="en"` عندما تكون اللغة `en`.

## 11. Rate Limiting

60 طلباً في الدقيقة لكل مستخدم مصادق (أو لكل IP قبل الدخول)، عبر مُقيّد `api`.

الدخول إضافةً: 10 طلبات في الدقيقة لكل اسم مستخدم مع IP.

HTTP 429 و`code` = `RATE_LIMITED` والرسالة "عدد كبير من الطلبات. يرجى المحاولة بعد قليل."

معترض Angular: أعد محاولة GET بتأخير متصاعد. لـ POST وPUT وPATCH وDELETE أظهر تنبيهاً ولا تُعِد الإرسال تلقائياً حتى لا تتكرر عملية إنشاء.

## 12. Cross-Cutting Concerns

عزل السكن: سجل في سكن آخر يرجع 404 وليس 403. الواجهة تعرض "غير موجود" ولا تستنتج أن السجل موجود.

الشراء المؤكد غير قابل للتعديل. أخفِ التعديل والحذف عندما `status.value` ليس `draft`، واعرض إلغاءً (للمدير) ثم إنشاء مسودة جديدة.

المال نص. إن ظهر حقل مال كرقم فذلك خلل في الخادم.

أمثلة `message` في وثائق الوحدات من `lang/ar/messages.php`. اعرض النص الراجع كما هو.

## 13. Postman / Testing

المجموعة والبيئة موجودتان في `docs/postman/`.

```text
newman run docs/postman/5alsen.postman_collection.json -e docs/postman/5alsen.postman_environment.json
```

المتغيرات المستخدمة في الأمثلة: `base_url`، `token`، `housing_id`. البيئة تعرّف أيضاً معرّفات الأعضاء والتصنيف والشراء والعنصر والدفعة والمشارك والتسوية. لا تطبع `admin_password` في الواجهة.

تحقق سريع من الغلاف على الخادم المحلي: `php artisan test --filter=EnvelopeContractTest`.

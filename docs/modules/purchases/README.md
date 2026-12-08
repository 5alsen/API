# المشتريات API

## Overview

مسودة شراء يسجّلها أي عضو نشط: عنوان وتاريخ، ثم عناصر (منتج وكمية وسعر وتصنيف)، ثم من دفع ومن استهلك كل عنصر. المدير يؤكد المسودة فتُحسب ديون الأزواج، أو يلغي عملية مؤكدة. بعد التأكيد أو الإلغاء لا يُعدَّل السجل؛ الإلغاء لا يحذف صفوف الدين، والقراءات المالية تتجاهل غير المؤكد.

## Base Path

`/api/v1/purchases`

المشاركون تحت `/api/v1/purchase-items/{item}/participants`.

## Authentication

Required: `Authorization: Bearer {token}`.

Housing header: `X-Housing-Id: {id}` (required if the user has 2+ housings).

القراءة والكتابة على المسودة لأي عضو نشط في السكن. التأكيد والإلغاء للمدير فقط.

## Endpoints

| Method | Path | Auth | Role | Purpose |
|---|---|---|---|---|
| GET | `/api/v1/purchases` | ✅ | أي عضو نشط | قائمة المشتريات |
| POST | `/api/v1/purchases` | ✅ | أي عضو نشط | إنشاء مسودة |
| GET | `/api/v1/purchases/{purchase}` | ✅ | أي عضو نشط | التفاصيل مع العناصر والمدفوعات |
| PUT | `/api/v1/purchases/{purchase}` | ✅ | أي عضو نشط | تعديل مسودة |
| DELETE | `/api/v1/purchases/{purchase}` | ✅ | أي عضو نشط | حذف مسودة وعناصرها |
| POST | `/api/v1/purchases/{purchase}/confirm` | ✅ | مدير | تأكيد وحساب الديون |
| POST | `/api/v1/purchases/{purchase}/cancel` | ✅ | مدير | إلغاء عملية مؤكدة |
| POST | `/api/v1/purchases/{purchase}/items` | ✅ | أي عضو نشط | إضافة عنصر لمسودة |
| PUT | `/api/v1/purchases/{purchase}/items/{item}` | ✅ | أي عضو نشط | تعديل عنصر |
| DELETE | `/api/v1/purchases/{purchase}/items/{item}` | ✅ | أي عضو نشط | حذف عنصر |
| GET | `/api/v1/purchases/{purchase}/payments` | ✅ | أي عضو نشط | مساهمات الشراء |
| POST | `/api/v1/purchases/{purchase}/payments` | ✅ | أي عضو نشط | تسجيل مساهمة |
| PUT | `/api/v1/purchases/{purchase}/payments/{payment}` | ✅ | أي عضو نشط | تعديل مساهمة |
| DELETE | `/api/v1/purchases/{purchase}/payments/{payment}` | ✅ | أي عضو نشط | حذف مساهمة |
| GET | `/api/v1/purchase-items/{item}/participants` | ✅ | أي عضو نشط | مشاركو العنصر |
| POST | `/api/v1/purchase-items/{item}/participants` | ✅ | أي عضو نشط | إضافة مشارك |
| PUT | `/api/v1/purchase-items/{item}/participants/{participant}` | ✅ | أي عضو نشط | تعديل الحصة |
| DELETE | `/api/v1/purchase-items/{item}/participants/{participant}` | ✅ | أي عضو نشط | حذف مشارك |

المال نص بخانتين (`"100.00"`). الكمية نص حتى ثلاث خانات (`"2.500"`). العميل لا يرسل `total_amount` ولا `total_price`؛ الخادم يحسبهما.

## Request / Response Examples

شكل الشراء في التفاصيل (العناصر والمدفوعات محمّلة دائماً):

```json
{
  "id": 5,
  "title": "مشتريات الجمعة",
  "total_amount": "300.00",
  "purchased_at": "2026-12-01T10:00:00+00:00",
  "notes": "السوق",
  "status": { "value": "draft", "label": "مسودة" },
  "created_by": { "id": 1, "display_name": "أحمد" },
  "confirmed_by": null,
  "confirmed_at": null,
  "cancelled_by": null,
  "cancelled_at": null,
  "cancellation_reason": null,
  "created_at": "2026-12-08T15:19:43+00:00",
  "updated_at": "2026-12-08T15:19:43+00:00",
  "items": [
    {
      "id": 3,
      "product_name": "حلويات",
      "quantity": "1.000",
      "unit_price": "100.00",
      "total_price": "100.00",
      "notes": null,
      "category": { "id": 1, "name": "وجبات" },
      "participants": [
        {
          "id": 9,
          "member": { "id": 1, "display_name": "أحمد" },
          "share_amount": "33.34"
        }
      ]
    }
  ],
  "payments": [
    {
      "id": 2,
      "member": { "id": 1, "display_name": "أحمد" },
      "amount": "100.00",
      "notes": "نقداً"
    }
  ]
}
```

`status.value` للمنطق: `draft` أو `confirmed` أو `cancelled`. `status.label` للعرض وقد يكون "مسودة" أو "مؤكد" أو "ملغي".

`debt_allocations` يغيب عن الاستجابة إلا عند التحميل. بعد التأكيد يكون شكله:

```json
{
  "id": 1,
  "debtor": { "id": 4, "display_name": "محمود" },
  "creditor": { "id": 1, "display_name": "أحمد" },
  "amount": "16.66",
  "created_at": "2026-12-08T15:19:43+00:00"
}
```

### قائمة المشتريات

**Request:**

```http
GET /api/v1/purchases?status=draft&created_by=1&from=2026-12-01&to=2026-12-31&search=جمعة&sort=purchased_at&include=items,payments&per_page=20&page=1
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
X-Locale: ar
```

**Response 200:**

```json
{
  "success": true,
  "message": "تم استرجاع عمليات الشراء.",
  "data": [
    {
      "id": 5,
      "title": "مشتريات الجمعة",
      "total_amount": "0.00",
      "purchased_at": "2026-12-01T10:00:00+00:00",
      "notes": "السوق",
      "status": { "value": "draft", "label": "مسودة" },
      "confirmed_at": null,
      "cancelled_at": null,
      "cancellation_reason": null,
      "created_at": "2026-12-08T15:19:43+00:00",
      "updated_at": "2026-12-08T15:19:43+00:00"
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

بدون `include` لا تُرجع `items` ولا `payments` ولا `debt_allocations` ولا ملخصات الأعضاء المرتبطة (`created_by` وغيرها) لأن العلاقة غير محمّلة. أرسل `include` عندما تحتاجها في القائمة.

### إنشاء مسودة

**Request:**

```http
POST /api/v1/purchases
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
Content-Type: application/json
X-Locale: ar

{
  "title": "مشتريات الجمعة",
  "purchased_at": "2026-12-01 10:00:00",
  "notes": "السوق"
}
```

`title` من 1 إلى 200. `purchased_at` مطلوب وليس في المستقبل. `notes` حتى 2000.

**Response 201:**

```json
{
  "success": true,
  "message": "تم إنشاء عملية الشراء بنجاح.",
  "data": {
    "id": 5,
    "title": "مشتريات الجمعة",
    "total_amount": "0.00",
    "purchased_at": "2026-12-01T10:00:00+00:00",
    "notes": "السوق",
    "status": { "value": "draft", "label": "مسودة" },
    "created_by": { "id": 1, "display_name": "أحمد" },
    "confirmed_by": null,
    "confirmed_at": null,
    "cancelled_by": null,
    "cancelled_at": null,
    "cancellation_reason": null,
    "items": [],
    "payments": []
  },
  "meta": null,
  "errors": null
}
```

المنشئ هو عضو المستخدم في السكن الحالي.

### تفاصيل الشراء

**Request:**

```http
GET /api/v1/purchases/5?include=allocations
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
X-Locale: ar
```

**Response 200:**

```json
{
  "success": true,
  "message": "تم استرجاع بيانات عملية الشراء.",
  "data": {
    "id": 5,
    "title": "مشتريات الجمعة",
    "total_amount": "300.00",
    "status": { "value": "confirmed", "label": "مؤكد" },
    "purchased_at": "2026-12-01T10:00:00+00:00",
    "notes": "السوق",
    "created_by": { "id": 1, "display_name": "أحمد" },
    "confirmed_by": { "id": 1, "display_name": "أحمد" },
    "confirmed_at": "2026-12-08T15:19:43+00:00",
    "cancelled_by": null,
    "cancelled_at": null,
    "cancellation_reason": null,
    "items": [],
    "payments": [],
    "debt_allocations": [
      {
        "id": 1,
        "debtor": { "id": 4, "display_name": "محمود" },
        "creditor": { "id": 1, "display_name": "أحمد" },
        "amount": "16.66",
        "created_at": "2026-12-08T15:19:43+00:00"
      }
    ]
  },
  "meta": null,
  "errors": null
}
```

التفاصيل تحمّل العناصر (مع التصنيف والمشاركين) والمدفوعات دائماً. `include=allocations` يضيف الديون. مسودة مع `include=allocations` ترجع `debt_allocations` مصفوفة فارغة. بدون المعامل يغيب المفتاح.

### تعديل مسودة

**Request:**

```http
PUT /api/v1/purchases/5
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
Content-Type: application/json
X-Locale: ar

{
  "title": "مشتريات الجمعة",
  "purchased_at": "2026-12-01 10:00:00",
  "notes": "السوق"
}
```

نفس قواعد الإنشاء.

**Response 200:**

```json
{
  "success": true,
  "message": "تم تحديث عملية الشراء بنجاح.",
  "data": {
    "id": 5,
    "title": "مشتريات الجمعة",
    "total_amount": "300.00",
    "status": { "value": "draft", "label": "مسودة" },
    "items": [],
    "payments": []
  },
  "meta": null,
  "errors": null
}
```

### حذف مسودة

**Request:**

```http
DELETE /api/v1/purchases/5
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
X-Locale: ar
```

**Response 200:**

```json
{
  "success": true,
  "message": "تم حذف عملية الشراء بنجاح.",
  "data": null,
  "meta": null,
  "errors": null
}
```

الحذف يزيل العناصر والمدفوعات والمشاركين. عملية مؤكدة أو ملغاة ترجع `purchase_not_draft`.

### تأكيد الشراء

**Request:**

```http
POST /api/v1/purchases/5/confirm
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
X-Locale: ar
```

بلا جسم. الشروط: مسودة، عنصر واحد على الأقل، كل إجمالي عنصر = الكمية × السعر، إجمالي الشراء = مجموع العناصر، كل عنصر حصصه كاملة، مجموع المساهمات = إجمالي الشراء، وكل دافع ومشارك عضو نشط في نفس السكن وحسابه نشط.

**Response 200:**

```json
{
  "success": true,
  "message": "تم تأكيد عملية الشراء بنجاح.",
  "data": {
    "id": 5,
    "status": { "value": "confirmed", "label": "مؤكد" },
    "total_amount": "300.00",
    "confirmed_by": { "id": 1, "display_name": "أحمد" },
    "confirmed_at": "2026-12-08T15:19:43+00:00",
    "debt_allocations": [
      {
        "debtor": { "id": 4, "display_name": "محمود" },
        "creditor": { "id": 1, "display_name": "أحمد" },
        "amount": "16.66"
      },
      {
        "debtor": { "id": 4, "display_name": "محمود" },
        "creditor": { "id": 2, "display_name": "محمد" },
        "amount": "16.67"
      }
    ]
  },
  "meta": null,
  "errors": null
}
```

أول فشل يرجع 422 ولا يكتب صفوف دين. تأكيد ثانٍ يرجع `purchase_not_draft`. غير المدير يرجع 403.

### إلغاء شراء مؤكد

**Request:**

```http
POST /api/v1/purchases/5/cancel
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
Content-Type: application/json
X-Locale: ar

{ "cancellation_reason": "أُدخلت فاتورة المتجر الخطأ." }
```

`cancellation_reason` من 10 إلى 1000 حرفاً.

**Response 200:**

```json
{
  "success": true,
  "message": "تم إلغاء عملية الشراء بنجاح.",
  "data": {
    "id": 5,
    "status": { "value": "cancelled", "label": "ملغي" },
    "cancelled_by": { "id": 1, "display_name": "أحمد" },
    "cancelled_at": "2026-12-08T15:19:43+00:00",
    "cancellation_reason": "أُدخلت فاتورة المتجر الخطأ.",
    "debt_allocations": []
  },
  "meta": null,
  "errors": null
}
```

صفوف التوزيع تبقى في قاعدة البيانات وتُستبعد من الأرصدة لأن الحالة لم تعد `confirmed`. العناصر والمدفوعات تبقى. مسودة أو عملية ملغاة مسبقاً ترجع `purchase_not_confirmed`.

### إضافة عنصر

**Request:**

```http
POST /api/v1/purchases/5/items
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
Content-Type: application/json
X-Locale: ar

{
  "category_id": 1,
  "product_name": "زيت",
  "quantity": "2.5",
  "unit_price": "40.00",
  "notes": null
}
```

`category_id` تصنيف نشط في السكن. `product_name` من 1 إلى 200. `quantity` أكبر من 0 وحتى `999999.999` وبحد أقصى 3 خانات. `unit_price` أكبر من 0 وحتى `9999999999.99` وبحد أقصى خانتين. `notes` حتى 1000.

**Response 201:**

```json
{
  "success": true,
  "message": "تم إضافة العنصر بنجاح.",
  "data": {
    "id": 8,
    "product_name": "زيت",
    "quantity": "2.500",
    "unit_price": "40.00",
    "total_price": "100.00",
    "notes": null,
    "category": { "id": 1, "name": "وجبات" }
  },
  "meta": null,
  "errors": null
}
```

`2.5 × 40.00` يُخزَّن `"100.00"`. `11.111 × 3.00` يُخزَّن `"33.33"` (تقريب نصف بعيداً عن الصفر). إجمالي الشراء يُعاد حسابه في نفس المعاملة. تصنيف سكن آخر أو تصنيف غير نشط خطأ تحقق على `category_id`.

### تعديل عنصر

**Request:**

```http
PUT /api/v1/purchases/5/items/8
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
Content-Type: application/json
X-Locale: ar

{
  "category_id": 1,
  "product_name": "زيت",
  "quantity": "2.5",
  "unit_price": "40.00",
  "notes": null
}
```

**Response 200:**

```json
{
  "success": true,
  "message": "تم تحديث العنصر بنجاح.",
  "data": {
    "id": 8,
    "product_name": "زيت",
    "quantity": "2.500",
    "unit_price": "40.00",
    "total_price": "100.00",
    "notes": null,
    "category": { "id": 1, "name": "وجبات" }
  },
  "meta": null,
  "errors": null
}
```

### حذف عنصر

**Request:**

```http
DELETE /api/v1/purchases/5/items/8
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
X-Locale: ar
```

**Response 200:**

```json
{
  "success": true,
  "message": "تم حذف العنصر بنجاح.",
  "data": null,
  "meta": null,
  "errors": null
}
```

### قائمة المساهمات

**Request:**

```http
GET /api/v1/purchases/5/payments?per_page=20&page=1
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
X-Locale: ar
```

**Response 200:**

```json
{
  "success": true,
  "message": "تم استرجاع المساهمات.",
  "data": [
    {
      "id": 2,
      "member": { "id": 1, "display_name": "أحمد" },
      "amount": "100.00",
      "notes": "نقداً"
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

الأحدث أولاً. يجوز أن يدفع عضو دون أن يستهلك، وأن يستهلك عضو دون أن يدفع. لا يُفحص تطابق المجموع هنا؛ ذلك عند التأكيد عبر `payments_mismatch`.

### تسجيل مساهمة

**Request:**

```http
POST /api/v1/purchases/5/payments
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
Content-Type: application/json
X-Locale: ar

{
  "member_id": 1,
  "amount": "25.50",
  "notes": "نقداً"
}
```

`member_id` عضو نشط في السكن ووحيد على هذه العملية. `amount` أكبر من 0 وحتى `9999999999.99` وبخانتين كحد أقصى. أرسل المبلغ نصاً.

**Response 201:**

```json
{
  "success": true,
  "message": "تم تسجيل المساهمة بنجاح.",
  "data": {
    "id": 2,
    "member": { "id": 1, "display_name": "أحمد" },
    "amount": "25.50",
    "notes": "نقداً"
  },
  "meta": null,
  "errors": null
}
```

تكرار العضو خطأ تحقق. الرسالة: "يوجد مساهمة مسجلة بالفعل لهذا العضو في نفس عملية الشراء."

### تعديل مساهمة

**Request:**

```http
PUT /api/v1/purchases/5/payments/2
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
Content-Type: application/json
X-Locale: ar

{ "member_id": 1, "amount": "100.00", "notes": "نقداً" }
```

**Response 200:**

```json
{
  "success": true,
  "message": "تم تحديث المساهمة بنجاح.",
  "data": {
    "id": 2,
    "member": { "id": 1, "display_name": "أحمد" },
    "amount": "100.00",
    "notes": "نقداً"
  },
  "meta": null,
  "errors": null
}
```

### حذف مساهمة

**Request:**

```http
DELETE /api/v1/purchases/5/payments/2
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
X-Locale: ar
```

**Response 200:**

```json
{
  "success": true,
  "message": "تم حذف المساهمة بنجاح.",
  "data": null,
  "meta": null,
  "errors": null
}
```

### قائمة المشاركين

**Request:**

```http
GET /api/v1/purchase-items/8/participants?per_page=20&page=1
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
X-Locale: ar
```

**Response 200:**

```json
{
  "success": true,
  "message": "تم استرجاع المشاركين.",
  "data": [
    {
      "id": 9,
      "member": { "id": 1, "display_name": "أحمد" },
      "share_amount": "50.00"
    },
    {
      "id": 10,
      "member": { "id": 2, "display_name": "محمد" },
      "share_amount": "50.00"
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

الترتيب حسب معرّف العضو. عناصر مختلفة في نفس الشراء قد يختلف مشاركوها.

### إضافة مشارك

**Request:**

```http
POST /api/v1/purchase-items/8/participants
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
Content-Type: application/json
X-Locale: ar

{ "member_id": 2, "share_amount": "40.00" }
```

`share_amount` اختياري. احذفه أو أرسل `null` لتقسيم إجمالي العنصر بالتساوي.

التقسيم بالقروش الصحيحة. الأعضاء مرتبون بمعرّف العضو تصاعدياً. أول `إجمالي القروش % العدد` أعضاء يأخذ كل منهم قرشاً إضافياً. `100.00` على اثنين = `50.00` و`50.00`. `100.00` على ثلاثة = `33.34` ثم `33.33` ثم `33.33`.

حصة صريحة يجب أن يكتمل مجموعها إلى إجمالي العنصر. إن بقي مشارك واحد غيره تُسنَد البقية له ويجب أن تبقى أكبر من صفر. إن بقي اثنان أو أكثر لا تُعاد كتابة حصصهم؛ إن لم يساوِ المجموع الإجمالي يفشل الطلب بـ `shares_mismatch` وتُلغى المعاملة. حصة صريحة وحيدة يجب أن تساوي إجمالي العنصر.

**Response 201:**

```json
{
  "success": true,
  "message": "تم إضافة المشارك بنجاح.",
  "data": {
    "id": 10,
    "member": { "id": 2, "display_name": "محمد" },
    "share_amount": "40.00"
  },
  "meta": null,
  "errors": null
}
```

تكرار العضو على العنصر خطأ تحقق: "هذا العضو مشارك بالفعل في هذا العنصر."

### تعديل حصة

**Request:**

```http
PUT /api/v1/purchase-items/8/participants/10
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
Content-Type: application/json
X-Locale: ar

{ "member_id": 2, "share_amount": "50.00" }
```

**Response 200:**

```json
{
  "success": true,
  "message": "تم تحديث حصة المشارك بنجاح.",
  "data": {
    "id": 10,
    "member": { "id": 2, "display_name": "محمد" },
    "share_amount": "50.00"
  },
  "meta": null,
  "errors": null
}
```

### حذف مشارك

**Request:**

```http
DELETE /api/v1/purchase-items/8/participants/10
Authorization: Bearer {{token}}
X-Housing-Id: {{housing_id}}
X-Locale: ar
```

**Response 200:**

```json
{
  "success": true,
  "message": "تم حذف المشارك بنجاح.",
  "data": null,
  "meta": null,
  "errors": null
}
```

حذف من تقسيم متساوٍ يعيد توزيع الإجمالي على الباقين. حذف من تقسيم مخصص لا يعيد كتابة الباقي ويفشل بـ `shares_mismatch` إن لم يعد المجموع يساوي إجمالي العنصر.

## Error Responses

| HTTP | code | sub_code | Arabic message | When |
|---|---|---|---|---|
| 422 | `BUSINESS_RULE_VIOLATION` | `purchase_not_draft` | "لا يمكن التعديل إلا على عمليات الشراء في حالة مسودة." | تعديل أو حذف أو عنصر أو دفعة أو مشارك على غير مسودة. تأكيد غير المسودة يستخدم نفس الرمز |
| 422 | `BUSINESS_RULE_VIOLATION` | `purchase_not_confirmed` | "يمكن إلغاء عمليات الشراء المؤكدة فقط." | إلغاء مسودة أو عملية ملغاة |
| 422 | `BUSINESS_RULE_VIOLATION` | `purchase_empty` | "يجب أن تحتوي عملية الشراء على عنصر واحد على الأقل." | تأكيد بلا عناصر |
| 422 | `BUSINESS_RULE_VIOLATION` | `item_total_mismatch` | "إجمالي العنصر \":name\" لا يطابق حاصل ضرب الكمية في سعر الوحدة." | فساد إجمالي عنصر عند التأكيد |
| 422 | `BUSINESS_RULE_VIOLATION` | `total_mismatch` | "إجمالي عملية الشراء لا يطابق مجموع إجماليات العناصر." | عند التأكيد |
| 422 | `BUSINESS_RULE_VIOLATION` | `item_without_participants` | "العنصر \":name\" ليس له مشاركون." | عند التأكيد |
| 422 | `BUSINESS_RULE_VIOLATION` | `shares_mismatch` | "حصص المشاركين لا تساوي إجمالي العنصر." | كتابة المشاركين أو عند التأكيد |
| 422 | `BUSINESS_RULE_VIOLATION` | `purchase_without_payments` | "يجب تسجيل مساهمة واحدة على الأقل في عملية الشراء." | عند التأكيد |
| 422 | `BUSINESS_RULE_VIOLATION` | `payments_mismatch` | "مجموع المساهمات لا يساوي إجمالي عملية الشراء." | عند التأكيد |
| 422 | `BUSINESS_RULE_VIOLATION` | `cross_housing_member` | "يجب أن يكون جميع المساهمين والمشاركين من نفس السكن." | عند التأكيد |
| 422 | `BUSINESS_RULE_VIOLATION` | `inactive_member_in_purchase` | "يجب أن يكون جميع المساهمين والمشاركين أعضاء نشطين." | عند التأكيد |
| 422 | `VALIDATION_ERROR` | `null` | "البيانات المرسلة غير صحيحة." | حقل غير صالح، أو عضو غير نشط، أو تصنيف غير نشط، أو تكرار عضو |
| 403 | `FORBIDDEN` | `null` | "ليس لديك صلاحية للقيام بهذا الإجراء." | تأكيد أو إلغاء من غير مدير |
| 404 | `NOT_FOUND` | `null` | "العنصر المطلوب غير موجود." | شراء أو عنصر أو دفعة أو مشارك في سكن آخر |
| 401 | `UNAUTHENTICATED` | `null` | "يجب تسجيل الدخول أولاً." | بلا رمز |

`payment_exceeds_total` مذكور في فهرس الأخطاء وغير مُرجَع. التأكيد يستخدم `payments_mismatch`.

سبب الإلغاء الناقص رسالة تحقق، ونص الكتالوج: "سبب الإلغاء مطلوب."

## Filters & Pagination

| Query | Behavior |
|---|---|
| `status` | `draft` أو `confirmed` أو `cancelled`. الغياب يعني الكل |
| `created_by` | معرّف عضو في السكن الحالي |
| `from`, `to` | تاريخان شاملان على `purchased_at` |
| `search` | `LIKE` على `title` |
| `sort` | `created_at` (الافتراضي) أو `purchased_at` أو `total_amount`. تنازلي دائماً |
| `include` | قائمة مفصولة بفاصلة: `items`, `payments`, `items.participants`, `allocations`. `participants` مرادف لـ `items.participants` |
| `per_page` | افتراضي 20، والحد 100. ينطبق على القائمة والمدفوعات والمشاركين |
| `page` | رقم الصفحة |

## State Machine

```text
إنشاء → draft → confirm → confirmed
                  ↘ حذف (نهائي، يمسح الصف)
                            confirmed → cancel → cancelled
```

| من | الإجراء | إلى | من ينفّذ | أثر جانبي |
|---|---|---|---|---|
| — | POST `/purchases` | `draft` | أي عضو نشط | `total_amount` = `"0.00"` |
| `draft` | تعديل الرأس أو العناصر أو الدفعات أو المشاركين | `draft` | أي عضو نشط | إعادة حساب الإجمالي |
| `draft` | DELETE | محذوف | أي عضو نشط | حذف العناصر والدفعات والمشاركين |
| `draft` | POST `confirm` | `confirmed` | مدير | كتابة `purchase_debt_allocations` |
| `confirmed` | POST `cancel` | `cancelled` | مدير | الصفوف تبقى؛ الأرصدة تتجاهل العملية |
| `confirmed` أو `cancelled` | أي تعديل مسودة | مرفوض 422 | — | `purchase_not_draft` |
| غير `confirmed` | cancel | مرفوض 422 | — | `purchase_not_confirmed` |

لا رجوع من `cancelled` إلى `confirmed`. الواجهة تعرض "إلغاء ثم مسودة جديدة" ولا زر تعديل على المؤكد.

### توزيع الدين

لكل عملية مؤكدة: `صافي العضو = ما دفع − ما استهلك`. الموجب دائن والسالب مدين والصفر لا هذا ولا ذاك. الطرفان مرتبان بمعرّف العضو تصاعدياً. المسير يأخذ `الأدنى` من المتبقي عند الطرفين. العضو لا يكون الطرفين معاً. المبالغ بنطاق خانتين. إن كان كل صافٍ صفراً لا تُدرج صفوف.

مثال السكن (أحمد مدير، محمد، علي، محمود) وإجمالي `300.00`:

- وجبة `100.00` بالتساوي بين أحمد ومحمد.
- مشروبات `100.00` بالتساوي بين محمد وعلي.
- حلويات `100.00` بين أحمد ومحمد ومحمود (`33.34` و`33.33` و`33.33` حسب ترتيب المعرّف).
- المدفوعات: أحمد `100.00`، محمد `150.00`، علي `50.00`.

الصافي: أحمد `+16.66`، محمد `+16.67`، علي `0.00`، محمود `-33.33`. التأكيد يكتب صفين: محمود ← أحمد `16.66` ومحمود ← محمد `16.67`.

## Cross-References

- التصنيف النشط: [التصنيفات](../categories/README.md).
- الأرصدة بعد التأكيد: [المالية](../finance/README.md) و[docs/finance-api.md](../../finance-api.md).
- سداد الدين: [التسويات](../settlements/README.md).
- [docs/api-error-codes.md](../../api-error-codes.md).

## Gotchas

- المال نص. الكمية نص. لا تحويل إلى `number` قبل الجمع.
- `status.value` للمنطق و`status.label` للعرض. لا تُثبّت "مسودة" في الواجهة.
- أخفِ التعديل والحذف عندما `status.value !== "draft"`.
- أخفِ التأكيد والإلغاء عن غير المدير.
- سجل سكن آخر هو 404.
- إلغاء الشراء لا يلغي تسوية مؤكدة مرتبطة به. الدين القائم يُقصّ إلى `0.00` إن تجاوزته التسوية. راجع المالية.

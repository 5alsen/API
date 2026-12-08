# API error codes

The `message` field is localized. Default is Arabic. Send `X-Locale: en` for English. `code` and `sub_code` are always English (contract).

تصرف الواجهة لكل `sub_code`: [docs/frontend-guide.md](frontend-guide.md). فهرس الوحدات: [docs/modules/README.md](modules/README.md).

`code` is a stable category. Clients can rely on it for control flow.

`sub_code` is an optional finer identifier. It is `null` when the failure has no domain-specific code. Clients may branch on `sub_code` when it is present.

Every error response uses this shape:

```json
{
  "success": false,
  "message": "...",
  "data": null,
  "meta": null,
  "errors": null,
  "code": "BUSINESS_RULE_VIOLATION",
  "sub_code": "last_admin"
}
```

Validation errors put field messages in `errors` and leave `sub_code` null.

## Error codes

| Code | HTTP | When it is used |
|---|---:|---|
| `VALIDATION_ERROR` | 422 | Request validation failed. `errors` contains the field messages. |
| `BUSINESS_RULE_VIOLATION` | 422 | A domain rule rejected the operation. |
| `UNAUTHENTICATED` | 401 | No valid bearer token, or the username and password do not match. |
| `FORBIDDEN` | 403 | The caller is authenticated but is not allowed to perform the action, or the account is inactive. |
| `NOT_FOUND` | 404 | The record does not exist, or it exists only in another housing. |
| `METHOD_NOT_ALLOWED` | 405 | The path exists, but not for this HTTP method. |
| `CONFLICT` | 409 | The operation conflicts with the current state, including choosing a housing when the caller belongs to more than one. |
| `UNSUPPORTED_MEDIA_TYPE` | 415 | The request content type is not supported. |
| `RATE_LIMITED` | 429 | The `api` limiter (60 requests per minute) or the login limiter was exceeded. |
| `SERVER_ERROR` | 500 | An unexpected failure. The message is `Server error.` when `APP_ENV` is `production`. |

`VALIDATION_ERROR`, `UNAUTHENTICATED`, `FORBIDDEN` from an authorization policy, `NOT_FOUND`, and `SERVER_ERROR` use `sub_code: null`.

## Sub codes

| sub_code | Module | HTTP | code | Example message | Arabic message |
|---|---|---:|---|---|---|
| `invalid_credentials` | Authentication | 401 | `UNAUTHENTICATED` | These credentials do not match our records. | بيانات الدخول غير صحيحة. |
| `inactive_account` | Authentication | 403 | `FORBIDDEN` | This account is inactive. | هذا الحساب غير نشط. يرجى التواصل مع مدير السكن. |
| `housing_required` | Housing | 403 | `FORBIDDEN` | You are not a member of any housing. | أنت غير مرتبط بأي سكن. |
| `housing_required` | Housing | 409 | `CONFLICT` | Multiple housings available. Specify X-Housing-Id. | لديك أكثر من سكن. يرجى تحديد السكن المطلوب. |
| `housing_forbidden` | Housing | 403 | `FORBIDDEN` | Your membership in this housing is not active. | ليس لديك صلاحية الوصول لهذا السكن. |
| `purchase_not_draft` | Purchases | 422 | `BUSINESS_RULE_VIOLATION` | Only draft purchases can be changed. Confirming a non-draft uses the same sub code with "Only draft purchases can be confirmed." | لا يمكن التعديل إلا على عمليات الشراء في حالة مسودة. |
| `purchase_not_confirmed` | Purchases | 422 | `BUSINESS_RULE_VIOLATION` | Only confirmed purchases can be cancelled. | يمكن إلغاء عمليات الشراء المؤكدة فقط. |
| `purchase_empty` | Purchases | 422 | `BUSINESS_RULE_VIOLATION` | A purchase must contain at least one item. | يجب أن تحتوي عملية الشراء على عنصر واحد على الأقل. |
| `item_total_mismatch` | Purchases | 422 | `BUSINESS_RULE_VIOLATION` | Item "{name}" total does not match quantity × unit price. | إجمالي العنصر ":name" لا يطابق حاصل ضرب الكمية في سعر الوحدة. |
| `total_mismatch` | Purchases | 422 | `BUSINESS_RULE_VIOLATION` | Purchase total does not match the sum of item totals. | إجمالي عملية الشراء لا يطابق مجموع إجماليات العناصر. |
| `item_without_participants` | Purchases | 422 | `BUSINESS_RULE_VIOLATION` | Item "{name}" has no participants. | العنصر ":name" ليس له مشاركون. |
| `shares_mismatch` | Purchases | 422 | `BUSINESS_RULE_VIOLATION` | Participant shares must add up to the item total. On confirm: Item "{name}" participant shares do not add up to the item total. | حصص المشاركين لا تساوي إجمالي العنصر. |
| `purchase_without_payments` | Purchases | 422 | `BUSINESS_RULE_VIOLATION` | A purchase must have at least one contributor. | يجب تسجيل مساهمة واحدة على الأقل في عملية الشراء. |
| `payments_mismatch` | Purchases | 422 | `BUSINESS_RULE_VIOLATION` | Purchase contributions do not add up to the purchase total. | مجموع المساهمات لا يساوي إجمالي عملية الشراء. |
| `cross_housing_member` | Purchases | 422 | `BUSINESS_RULE_VIOLATION` | All members must belong to the same housing. | يجب أن يكون جميع المساهمين والمشاركين من نفس السكن. |
| `inactive_member_in_purchase` | Purchases | 422 | `BUSINESS_RULE_VIOLATION` | All members must be active. | يجب أن يكون جميع المساهمين والمشاركين أعضاء نشطين. |
| `payment_exceeds_total` | Purchases | 422 | `BUSINESS_RULE_VIOLATION` | Named earlier and not returned. Contributions are checked with `payments_mismatch`. | — (not produced; no lang key) |
| `last_admin` | Members | 422 | `BUSINESS_RULE_VIOLATION` | The housing must keep at least one active administrator. | لا يمكن تعطيل آخر مدير في السكن. |
| `invalid_member` | Members | 422 | `BUSINESS_RULE_VIOLATION` | The member does not belong to this housing. | العضو غير موجود. |
| `inactive_member` | Members | 422 | `BUSINESS_RULE_VIOLATION` | Inactive or departed members cannot participate in new purchases. | هذا العضو غير نشط ولا يمكن استخدامه في عمليات جديدة. |
| `category_in_use` | Categories | 409 | `CONFLICT` | This category is used by purchase items and cannot be deleted. Deactivate it instead. | لا يمكن حذف تصنيف مستخدم في عمليات شراء سابقة. |

## Housing access

`housing_required` keeps one sub code and changes the status with the situation:

- The user has no housing membership: HTTP 403, message `You are not a member of any housing.`
- The user has two or more housings and did not send `X-Housing-Id`: HTTP 409, message `Multiple housings available. Specify X-Housing-Id.`

`housing_forbidden` (HTTP 403) is used only when the caller has a membership that is not active (inactive or left). The message is `Your membership in this housing is not active.` A user with no membership at all stays `housing_required` (403), not `housing_forbidden`.

A record that exists in another housing is HTTP 404 `NOT_FOUND`, not 403. Member, category, purchase, item, payment, and participant reads and mutations follow that rule so a caller cannot learn that the other housing has the record. An `X-Housing-Id` for a housing the caller does not belong to is the same 404. Existing member and category tests already expect 404 for those reads and updates. Validation that a category or member belongs to the current housing stays HTTP 422.

`invalid_member` and `inactive_member` remain available for membership eligibility. Draft purchase writes validate the member directly and return `VALIDATION_ERROR` when the member is inactive, left, or outside the housing.

`payment_exceeds_total` is not produced. Confirmation checks the contribution total with `payments_mismatch`. Confirm and cancel are admin actions. A second confirm returns `purchase_not_draft`. A cancel of anything other than a confirmed purchase returns `purchase_not_confirmed`.

Phase 3 balance, debt, and profile reads add no `sub_code` of their own. A missing member in another housing is HTTP 404 `NOT_FOUND`. An inactive account is HTTP 403 `inactive_account`. Invalid filters are HTTP 422 `VALIDATION_ERROR`.

Settlement writes add:

| `sub_code` | HTTP | When | Arabic message |
|---|---|---|---|
| `settlement_same_member` | 422 | `from_member_id` and `to_member_id` are the same member | لا يمكن أن يكون المرسل والمستقبل نفس الشخص. |
| `settlement_exceeds_debt` | 422 | amount is greater than outstanding debt in that direction, at create or at confirm | المبلغ يتجاوز الدين المستحق. |
| `settlement_not_pending` | 422 | confirm of a settlement that is not pending | يمكن تأكيد التسويات المعلقة فقط. |
| `settlement_not_cancellable` | 422 | cancel of a settlement that is already cancelled | لا يمكن إلغاء تسوية ملغاة بالفعل. |
| `inactive_member_in_settlement` | 422 | either member is not active | يجب أن يكون طرفا التسوية من الأعضاء النشطين. |

A settlement in another housing is HTTP 404 `NOT_FOUND`. Creating or confirming without the required role is HTTP 403 `FORBIDDEN`. If a later purchase cancellation leaves a confirmed settlement larger than the remaining allocation, the debt read clamps that pair to `0.00` and logs a warning outside production. It does not add a `sub_code`.

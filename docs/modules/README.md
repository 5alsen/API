# توثيق الواجهة الأمامية للوحدات

هذه الصفحات هي عقد الواجهة الأمامية. كل وحدة تشرح المسارات، أشكال الطلب والاستجابة، والأخطاء كما ترجعها الـ API مع اللغة الافتراضية `ar`.

أمثلة `message` مأخوذة من `lang/ar/messages.php`. اعرض النص الذي يرجع الخادم؛ لا تُعِد كتابة الرسائل في الواجهة.

## أين تعيش الوثائق

| الملف | الدور |
|---|---|
| `docs/modules/{module}/README.md` | عقد الوحدة للواجهة: المسارات والأمثلة |
| `docs/frontend-guide.md` | الغلاف، الأخطاء، الصفحات، المال، التواريخ، اللغة |
| `docs/api-error-codes.md` | يبقى في مكانه. فهرس `code` و`sub_code` |
| `docs/finance-api.md` | يبقى في مكانه. تفاصيل حساب الأرصدة والديون |
| `docs/lan-setup.md` | إعداد الشبكة المحلية. ليس عقد واجهة |
| `docs/purchases-api.md` | تحويل قصير إلى `docs/modules/purchases/README.md` |
| `docs/settlements-api.md` | تحويل قصير إلى `docs/modules/settlements/README.md` |
| `docs/reports-api.md` | تحويل قصير إلى `docs/modules/reports/README.md` |

`docs/finance-api.md` لم يُنقل. صفحة الوحدة `docs/modules/finance/README.md` تغطي المسارات والأمثلة، والملف القديم يبقى مرجع حساب الأرصدة والقيود.

`docs/api-error-codes.md` لم يُنقل لأنه مشترك بين كل الوحدات. جدول تصرف الواجهة لكل `sub_code` موجود في `docs/frontend-guide.md`.

## الوحدات

- [المصادقة](authentication/README.md)
- [السكن](housing/README.md)
- [الأعضاء](members/README.md)
- [التصنيفات](categories/README.md)
- [المشتريات](purchases/README.md)
- [التسويات](settlements/README.md)
- [المالية](finance/README.md)
- [التقارير](reports/README.md)
- [سجل الأنشطة](activity-logs/README.md) — بانتظار الجزء 2

دليل الواجهة: [docs/frontend-guide.md](../frontend-guide.md).

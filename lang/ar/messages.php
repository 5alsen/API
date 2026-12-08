<?php

return [
    // Authentication
    'invalid_credentials' => 'بيانات الدخول غير صحيحة.',
    'inactive_account' => 'هذا الحساب غير نشط. يرجى التواصل مع مدير السكن.',
    'logged_out' => 'تم تسجيل الخروج بنجاح.',
    'password_changed' => 'تم تغيير كلمة المرور بنجاح. يرجى تسجيل الدخول مرة أخرى.',
    'current_password_incorrect' => 'كلمة المرور الحالية غير صحيحة.',
    'unauthenticated' => 'يجب تسجيل الدخول أولاً.',
    'me_retrieved' => 'تم استرجاع بيانات المستخدم الحالي.',

    // Housing
    'housing_required' => 'أنت غير مرتبط بأي سكن.',
    'housing_multiple_required' => 'لديك أكثر من سكن. يرجى تحديد السكن المطلوب.',
    'housing_forbidden' => 'ليس لديك صلاحية الوصول لهذا السكن.',
    'housing_retrieved' => 'تم استرجاع بيانات السكن.',
    'housing_members_retrieved' => 'تم استرجاع أعضاء السكن.',
    'housing_settings_retrieved' => 'تم استرجاع إعدادات السكن.',

    // Members
    'last_admin' => 'لا يمكن تعطيل آخر مدير في السكن.',
    'invalid_member' => 'العضو غير موجود.',
    'inactive_member' => 'هذا العضو غير نشط ولا يمكن استخدامه في عمليات جديدة.',
    'member_created' => 'تم إنشاء العضو بنجاح.',
    'member_updated' => 'تم تحديث بيانات العضو بنجاح.',
    'member_status_updated' => 'تم تحديث حالة العضو بنجاح.',
    'members_retrieved' => 'تم استرجاع الأعضاء.',
    'member_retrieved' => 'تم استرجاع بيانات العضو.',

    // Categories
    'category_in_use' => 'لا يمكن حذف تصنيف مستخدم في عمليات شراء سابقة.',
    'category_created' => 'تم إنشاء التصنيف بنجاح.',
    'category_updated' => 'تم تحديث التصنيف بنجاح.',
    'category_deleted' => 'تم حذف التصنيف بنجاح.',
    'category_status_updated' => 'تم تحديث حالة التصنيف بنجاح.',
    'categories_retrieved' => 'تم استرجاع التصنيفات.',
    'category_retrieved' => 'تم استرجاع بيانات التصنيف.',
    'inactive_category' => 'هذا التصنيف غير نشط ولا يمكن استخدامه في عمليات جديدة.',

    // Purchases
    'purchase_created' => 'تم إنشاء عملية الشراء بنجاح.',
    'purchase_updated' => 'تم تحديث عملية الشراء بنجاح.',
    'purchase_deleted' => 'تم حذف عملية الشراء بنجاح.',
    'purchase_confirmed' => 'تم تأكيد عملية الشراء بنجاح.',
    'purchase_cancelled' => 'تم إلغاء عملية الشراء بنجاح.',
    'purchases_retrieved' => 'تم استرجاع عمليات الشراء.',
    'purchase_retrieved' => 'تم استرجاع بيانات عملية الشراء.',
    'purchase_not_draft' => 'لا يمكن التعديل إلا على عمليات الشراء في حالة مسودة.',
    'purchase_not_confirmed' => 'يمكن إلغاء عمليات الشراء المؤكدة فقط.',
    'purchase_empty' => 'يجب أن تحتوي عملية الشراء على عنصر واحد على الأقل.',
    'item_total_mismatch' => 'إجمالي العنصر ":name" لا يطابق حاصل ضرب الكمية في سعر الوحدة.',
    'total_mismatch' => 'إجمالي عملية الشراء لا يطابق مجموع إجماليات العناصر.',
    'item_without_participants' => 'العنصر ":name" ليس له مشاركون.',
    'shares_mismatch' => 'حصص المشاركين لا تساوي إجمالي العنصر.',
    'purchase_without_payments' => 'يجب تسجيل مساهمة واحدة على الأقل في عملية الشراء.',
    'payments_mismatch' => 'مجموع المساهمات لا يساوي إجمالي عملية الشراء.',
    'cross_housing_member' => 'يجب أن يكون جميع المساهمين والمشاركين من نفس السكن.',
    'inactive_member_in_purchase' => 'يجب أن يكون جميع المساهمين والمشاركين أعضاء نشطين.',
    'cancellation_reason_required' => 'سبب الإلغاء مطلوب.',

    // Items
    'item_created' => 'تم إضافة العنصر بنجاح.',
    'item_updated' => 'تم تحديث العنصر بنجاح.',
    'item_deleted' => 'تم حذف العنصر بنجاح.',

    // Payments
    'payment_created' => 'تم تسجيل المساهمة بنجاح.',
    'payment_updated' => 'تم تحديث المساهمة بنجاح.',
    'payment_deleted' => 'تم حذف المساهمة بنجاح.',
    'payment_duplicate_member' => 'يوجد مساهمة مسجلة بالفعل لهذا العضو في نفس عملية الشراء.',
    'payments_retrieved' => 'تم استرجاع المساهمات.',

    // Participants
    'participant_created' => 'تم إضافة المشارك بنجاح.',
    'participant_updated' => 'تم تحديث حصة المشارك بنجاح.',
    'participant_deleted' => 'تم حذف المشارك بنجاح.',
    'participant_duplicate_member' => 'هذا العضو مشارك بالفعل في هذا العنصر.',
    'participants_retrieved' => 'تم استرجاع المشاركين.',

    // Settlements
    'settlement_created' => 'تم تسجيل التسوية بنجاح.',
    'settlement_confirmed' => 'تم تأكيد التسوية بنجاح.',
    'settlement_cancelled' => 'تم إلغاء التسوية بنجاح.',
    'settlements_retrieved' => 'تم استرجاع التسويات.',
    'settlement_retrieved' => 'تم استرجاع بيانات التسوية.',
    'settlement_same_member' => 'لا يمكن أن يكون المرسل والمستقبل نفس الشخص.',
    'settlement_not_pending' => 'يمكن تأكيد التسويات المعلقة فقط.',
    'settlement_not_cancellable' => 'لا يمكن إلغاء تسوية ملغاة بالفعل.',
    'settlement_exceeds_debt' => 'المبلغ يتجاوز الدين المستحق.',
    'inactive_member_in_settlement' => 'يجب أن يكون طرفا التسوية من الأعضاء النشطين.',

    // Finance
    'overview_retrieved' => 'تم استرجاع النظرة العامة.',
    'balances_retrieved' => 'تم استرجاع الأرصدة.',
    'member_balances_retrieved' => 'تم استرجاع أرصدة الأعضاء.',
    'debts_retrieved' => 'تم استرجاع الديون.',
    'financial_profile_retrieved' => 'تم استرجاع الملف المالي للعضو.',
    'transactions_retrieved' => 'تم استرجاع المعاملات.',
    'member_debts_retrieved' => 'تم استرجاع ديون العضو.',

    // Reports
    'overview_report_retrieved' => 'تم استرجاع تقرير النظرة العامة.',
    'expenses_report_retrieved' => 'تم استرجاع تقرير المصروفات.',
    'categories_report_retrieved' => 'تم استرجاع تقرير التصنيفات.',
    'members_report_retrieved' => 'تم استرجاع تقرير الأعضاء.',
    'daily_report_retrieved' => 'تم استرجاع التقرير اليومي.',
    'weekly_report_retrieved' => 'تم استرجاع التقرير الأسبوعي.',
    'monthly_report_retrieved' => 'تم استرجاع التقرير الشهري.',

    // Activity logs
    'activity_logs_retrieved' => 'تم استرجاع سجل الأنشطة.',
    'activity_log_retrieved' => 'تم استرجاع النشاط.',
    'activity_purchase_created' => 'تم إنشاء شراء ":title".',
    'activity_purchase_updated' => 'تم تحديث شراء ":title".',
    'activity_purchase_confirmed' => 'تم تأكيد شراء ":title".',
    'activity_purchase_cancelled' => 'تم إلغاء شراء ":title".',
    'activity_purchase_item_created' => 'تم إضافة عنصر ":name" إلى الشراء.',
    'activity_purchase_item_updated' => 'تم تحديث عنصر ":name".',
    'activity_purchase_item_deleted' => 'تم حذف عنصر ":name".',
    'activity_purchase_payment_created' => 'تم تسجيل مساهمة بمبلغ :amount.',
    'activity_purchase_payment_updated' => 'تم تحديث مساهمة بمبلغ :amount.',
    'activity_purchase_payment_deleted' => 'تم حذف مساهمة بمبلغ :amount.',
    'activity_purchase_participant_created' => 'تم إضافة مشارك إلى عنصر ":name".',
    'activity_purchase_participant_updated' => 'تم تحديث مشارك في عنصر ":name".',
    'activity_purchase_participant_deleted' => 'تم حذف مشارك من عنصر ":name".',
    'activity_settlement_created' => 'تم إنشاء تسوية بمبلغ :amount.',
    'activity_settlement_confirmed' => 'تم تأكيد تسوية بمبلغ :amount.',
    'activity_settlement_cancelled' => 'تم إلغاء تسوية بمبلغ :amount.',
    'activity_member_created' => 'تم إنشاء العضو ":name".',
    'activity_member_updated' => 'تم تحديث العضو ":name".',
    'activity_member_deactivated' => 'تم تعطيل العضو ":name".',
    'activity_member_reactivated' => 'تم إعادة تفعيل العضو ":name".',
    'activity_category_created' => 'تم إنشاء تصنيف ":name".',
    'activity_category_updated' => 'تم تحديث تصنيف ":name".',
    'activity_category_status_changed' => 'تم تغيير حالة تصنيف ":name".',

    // Generic
    'ok' => 'تمت العملية بنجاح.',
    'created' => 'تم الإنشاء بنجاح.',
    'deleted' => 'تم الحذف بنجاح.',
    'not_found' => 'العنصر المطلوب غير موجود.',
    'forbidden' => 'ليس لديك صلاحية للقيام بهذا الإجراء.',
    'rate_limited' => 'عدد كبير من الطلبات. يرجى المحاولة بعد قليل.',
    'server_error' => 'حدث خطأ غير متوقع. يرجى المحاولة مرة أخرى.',
    'validation_failed' => 'البيانات المرسلة غير صحيحة.',
    'method_not_allowed' => 'طريقة الطلب غير مدعومة لهذا المسار.',
    'unsupported_media_type' => 'نوع المحتوى المرسل غير مدعوم.',
];

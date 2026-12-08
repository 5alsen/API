<?php

return [
    'purchase_status' => [
        'draft' => 'مسودة',
        'confirmed' => 'مؤكد',
        'cancelled' => 'ملغي',
    ],
    'settlement_status' => [
        'pending' => 'قيد الانتظار',
        'confirmed' => 'مؤكد',
        'cancelled' => 'ملغي',
    ],
    'member_role' => [
        'admin' => 'مدير',
        'member' => 'عضو',
    ],
    'member_status' => [
        'active' => 'نشط',
        'inactive' => 'غير نشط',
        'left' => 'غادر',
    ],
    'activity_action' => [
        'purchase' => [
            'created' => 'إنشاء عملية شراء',
            'updated' => 'تحديث عملية شراء',
            'confirmed' => 'تأكيد عملية شراء',
            'cancelled' => 'إلغاء عملية شراء',
        ],
        'purchase_item' => [
            'created' => 'إنشاء عنصر شراء',
            'updated' => 'تحديث عنصر شراء',
            'deleted' => 'حذف عنصر شراء',
        ],
        'purchase_payment' => [
            'created' => 'تسجيل مساهمة',
            'updated' => 'تحديث مساهمة',
            'deleted' => 'حذف مساهمة',
        ],
        'purchase_participant' => [
            'created' => 'إضافة مشارك',
            'updated' => 'تحديث مشارك',
            'deleted' => 'حذف مشارك',
        ],
        'settlement' => [
            'created' => 'إنشاء تسوية',
            'confirmed' => 'تأكيد تسوية',
            'cancelled' => 'إلغاء تسوية',
        ],
        'member' => [
            'created' => 'إنشاء عضو',
            'updated' => 'تحديث عضو',
            'deactivated' => 'تعطيل عضو',
            'reactivated' => 'إعادة تفعيل عضو',
        ],
        'category' => [
            'created' => 'إنشاء تصنيف',
            'updated' => 'تحديث تصنيف',
            'status_changed' => 'تغيير حالة تصنيف',
        ],
    ],
];

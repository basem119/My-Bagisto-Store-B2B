<?php

return [
    'admin' => [
        'acl' => [
            'commission' => 'إدارة عمولة البائع',
        ],
        'system' => [
            'marketplace' => [
                'title' => 'السوق الإلكتروني',
                'financial' => [
                    'title' => 'الإعدادات المالية',
                    'info' => 'إعداد رسوم الشركة والعمولة الافتراضية للبائع.',
                    'company-fee-rate' => 'نسبة رسوم منصة الشركة (%)',
                    'default-vendor-commission-rate' => 'نسبة عمولة البائع الافتراضية (%)',
                ],
            ],
        ],
        'vendors' => [
            'view' => [
                'commission-rate' => 'نسبة العمولة (%)',
                'use-default-rate' => 'استخدم النسبة الافتراضية',
                'save-commission-rate' => 'حفظ النسبة',
                'commission-rate-updated' => 'تم تحديث نسبة عمولة البائع.',
            ],
        ],
        'invoices' => [
            'company-fee' => 'رسوم منصة الشركة',
        ],
    ],
    'shop' => [
        'checkout' => [
            'company-fee' => 'رسوم منصة الشركة',
            'credit-arrangement' => [
                'choose' => 'يرجى اختيار الدفع الكامل أو شروط الدفع للدفع بالائتمان.',
                'days' => ':days يوم',
                'full-payment' => 'الدفع الكامل',
                'full-payment-hint' => 'ادفع المبلغ كاملاً على دفعة واحدة، تستحق خلال :days يوم.',
                'installments' => 'عدد الأقساط',
                'invalid-installments' => 'عدد الأقساط المختار غير مسموح به لشركتك.',
                'invalid-term' => 'مدة الدفع المختارة غير مسموح بها لشركتك.',
                'loading' => 'جارٍ تحميل خيارات الدفع...',
                'payment-terms' => 'شروط الدفع',
                'payment-terms-hint' => 'اختر مدة وعدد أقساط معتمدين لشركتك.',
                'saved' => 'تم حفظ ترتيب الدفع.',
                'term' => 'مدة الدفع',
                'title' => 'ترتيب الدفع بالائتمان',
                'unavailable' => 'الدفع بالائتمان غير متاح لهذه السلة.',
            ],
        ],
    ],
];
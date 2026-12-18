<?php

/**
 * BagHub Arabic overrides for the Bagisto admin package (`admin::app.*`).
 *
 * Laravel merges this file over packages/Webkul/Admin/src/Resources/lang/ar/app.php,
 * so only keys that ship untranslated (still English) upstream belong here.
 * Product and brand names (OpenAI, PayGlocal, SKU, CSV...) stay as they are.
 */
return [
    'sales' => [
        'rma' => [
            'all-rma' => [
                'view' => [
                    'cancel-item' => 'إلغاء العنصر',
                    'item-action-note' => 'هذا الإجراء يؤثر على الطلب ولا يمكن التراجع عنه.',
                    'order-actions' => 'إجراءات الطلب',
                    'refund-item' => 'استرداد العنصر',
                    'title' => 'المرتجعات',
                    'view-title' => 'المرتجعات',
                ],
            ],
        ],
    ],

    'catalog' => [
        'products' => [
            'edit' => [
                'categories' => [
                    'search' => 'ابحث في التصنيفات',
                ],
            ],
        ],
        'attributes' => [
            'create' => ['swatch' => 'عينة لون'],
            'edit' => ['swatch' => 'عينة لون'],
        ],
        'categories' => [
            'create' => ['slug' => 'الرابط المختصر (Slug)'],
            'edit' => ['slug' => 'الرابط المختصر (Slug)'],
        ],
    ],

    'settings' => [
        'locales' => [
            'index' => [
                'datagrid' => [
                    'ltr' => 'من اليسار لليمين',
                    'rtl' => 'من اليمين لليسار',
                ],
            ],
        ],
        'data-transfer' => [
            'imports' => [
                'create-success' => 'تم إنشاء الاستيراد بنجاح.',
                'delete-failed' => 'تعذر حذف الاستيراد بشكل غير متوقع.',
                'delete-success' => 'تم حذف الاستيراد بنجاح.',
                'not-valid' => 'الاستيراد غير صالح',
                'nothing-to-import' => 'لا توجد بيانات للاستيراد.',
                'setup-queue-error' => 'يرجى تغيير مشغّل الطوابير إلى "database" أو "redis" لبدء عملية الاستيراد.',
                'update-success' => 'تم تحديث الاستيراد بنجاح.',
            ],
        ],
    ],

    'configuration' => [
        'index' => [
            'general' => [
                'gdpr' => ['title' => 'حماية البيانات (GDPR)'],
                'exchange-rates' => [
                    'fixer' => ['api-key' => 'مفتاح API'],
                    'exchange-rates-api-section' => ['api-key' => 'مفتاح API'],
                ],
            ],
            'sales' => [
                'rma' => [
                    'title' => 'المرتجعات',
                    'setting' => ['title' => 'المرتجعات'],
                ],
            ],
            'cache-management' => [
                'full-page-cache' => [
                    'title' => 'التخزين المؤقت للصفحات',
                    'info' => 'عرض صفحات المتجر من ذاكرة التخزين المؤقت بدلاً من إنشائها لكل زائر.',
                    'settings' => [
                        'title' => 'الإعدادات',
                        'info' => 'تشغيل أو إيقاف التخزين المؤقت للصفحات واختيار مدة بقاء الصفحة مخزنة.',
                        'enabled' => 'تفعيل التخزين المؤقت للصفحات',
                        'enabled-info' => 'تُعرض صفحات المتجر من ذاكرة التخزين المؤقت. إيقافه يجعل كل صفحة تُنشأ من جديد مع كل زيارة.',
                        'lifetime' => 'مدة التخزين (بالدقائق)',
                        'lifetime-info' => 'المدة التي تبقى فيها الصفحة مخزنة قبل إنشائها من جديد. اتركه فارغاً لاستخدام القيمة الافتراضية للتطبيق.',
                    ],
                ],
            ],
        ],
    ],

    'components' => [
        'layouts' => [
            'sidebar' => ['rma' => 'المرتجعات'],
        ],
    ],

    'acl' => [
        'rma' => ['title' => 'المرتجعات'],
    ],
];

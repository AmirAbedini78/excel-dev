<?php

return [
    'company' => 'شرکت',
    'companies' => 'شرکت‌ها',
    'add' => 'افزودن شرکت',
    'dissociate' => 'برداشتن پیوند شرکت',
    'child' => 'شرکت زیرمجموعه | شرکت‌های زیرمجموعه',
    'create' => 'ایجاد شرکت',
    'export' => 'خروجی شرکت‌ها',
    'total' => 'مجموع شرکت‌ها',
    'import' => 'ورود شرکت‌ها',
    'create_with' => 'ایجاد شرکت با :name',
    'associate_with' => 'پیوند شرکت با :name',
    'associate_field_info' => 'از این فیلد برای یافتن و پیوند شرکت موجود به‌جای ایجاد شرکت جدید استفاده کنید.',
    'no_contacts_associated' => 'این شرکت مخاطب پیوندخورده‌ای ندارد.',
    'no_deals_associated' => 'این شرکت معامله پیوندخورده‌ای ندارد.',

    'exists_in_trash_by_email' => 'شرکتی با این نشانی ایمیل از قبل در سطل زباله وجود دارد و نمی‌توانید شرکت جدیدی با همان ایمیل بسازید؛ آیا می‌خواهید شرکت حذف‌شده را بازیابی کنید؟',

    'exists_in_trash_by_name' => 'شرکتی با همین نام از قبل در سطل زباله وجود دارد؛ آیا می‌خواهید شرکت حذف‌شده را بازیابی کنید؟',

    'exists_in_trash_by_phone' => 'شرکت (:company) با شماره‌های :phone_numbers از قبل در سطل زباله وجود دارد؛ آیا می‌خواهید شرکت حذف‌شده را بازیابی کنید؟',

    'possible_duplicate' => 'شرکت احتمالاً تکراری :display_name.',

    'count' => [
        'all' => '۱ شرکت | :count شرکت',
    ],

    'notifications' => [
        'assigned' => 'توسط :user به شرکت :name اختصاص داده شدید',
    ],

    'cards' => [
        'by_source' => 'شرکت‌ها بر اساس منبع',
        'by_day' => 'شرکت‌ها بر اساس روز',
    ],

    'settings' => [
        'automatically_associate_with_contacts' => 'ایجاد و پیوند خودکار شرکت‌ها با مخاطبان',
        'automatically_associate_with_contacts_info' => 'مخاطبان را بر اساس نشانی ایمیل مخاطب و دامنه شرکت به‌صورت خودکار با شرکت‌ها پیوند دهید.',
    ],

    'industry' => [
        'industries' => 'صنایع',
        'industry' => 'صنعت',
    ],

    'views' => [
        'all' => 'همه شرکت‌ها',
        'my' => 'شرکت‌های من',
        'my_recently_assigned' => 'شرکت‌های اخیراً اختصاص‌یافته به من',
    ],

    'mail_placeholders' => [
        'assigneer' => 'نام کاربری که شرکت را اختصاص داده است',
    ],

    'workflows' => [
        'triggers' => [
            'created' => 'شرکت ایجاد شد',
        ],
        'actions' => [
            'fields' => [
                'email_to_company' => 'ایمیل شرکت',
                'email_to_owner_email' => 'ایمیل مالک شرکت',
                'email_to_creator_email' => 'ایمیل ایجادکننده شرکت',
                'email_to_contact' => 'مخاطب اصلی شرکت',
            ],
        ],
    ],

    'validation' => [
        'email' => [
            'unique' => 'شرکتی با این ایمیل از قبل وجود دارد.',
        ],
    ],

    'empty_state' => [
        'title' => 'هنوز شرکتی ایجاد نکرده‌اید.',
        'description' => 'با ایجاد یک شرکت جدید شروع کنید.',
    ],
];

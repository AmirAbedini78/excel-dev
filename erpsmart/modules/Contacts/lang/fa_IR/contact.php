<?php

return [
    'contact' => 'مخاطب',
    'contacts' => 'مخاطبان',
    'convert' => 'تبدیل به مخاطب',
    'create' => 'ایجاد مخاطب',
    'add' => 'افزودن مخاطب',
    'total' => 'مجموع مخاطبان',
    'import' => 'ورود مخاطبان',
    'export' => 'خروجی مخاطبان',
    'no_companies_associated' => 'این مخاطب شرکت پیوندخورده‌ای ندارد.',
    'no_deals_associated' => 'این مخاطب معامله پیوندخورده‌ای ندارد.',
    'works_at' => ':job_title در :company',
    'create_with' => 'ایجاد مخاطب با :name',
    'associate_with' => 'پیوند مخاطب با :name',
    'associated_company' => 'شرکت مخاطب پیوندخورده',
    'dissociate' => 'برداشتن پیوند مخاطب',

    'exists_in_trash_by_email' => 'مخاطبی با این نشانی ایمیل از قبل در سطل زباله وجود دارد و نمی‌توانید مخاطب جدیدی با همان ایمیل بسازید؛ آیا می‌خواهید مخاطب حذف‌شده را بازیابی کنید؟',

    'exists_in_trash_by_phone' => 'مخاطب (:contact) با شماره‌های :phone_numbers از قبل در سطل زباله وجود دارد؛ آیا می‌خواهید مخاطب حذف‌شده را بازیابی کنید؟',

    'possible_duplicate' => 'مخاطب احتمالاً تکراری :display_name.',

    'associate_field_info' => 'از این فیلد برای یافتن و پیوند مخاطب موجود به‌جای ایجاد مخاطب جدید استفاده کنید.',

    'cards' => [
        'recently_created' => 'مخاطبان اخیراً ایجادشده',
        'recently_created_info' => 'نمایش :total مخاطب آخر ایجادشده در :days روز گذشته، مرتب‌شده از جدیدترین در بالا.',
        'by_day' => 'مخاطبان بر اساس روز',
        'by_source' => 'مخاطبان بر اساس منبع',
    ],

    'count' => [
        'all' => '۱ مخاطب | :count مخاطب',
    ],

    'notifications' => [
        'assigned' => 'توسط :user به مخاطب :name اختصاص داده شدید',
    ],

    'views' => [
        'all' => 'همه مخاطبان',
        'my' => 'مخاطبان من',
        'my_recently_assigned' => 'مخاطبان اخیراً اختصاص‌یافته به من',
    ],

    'mail_placeholders' => [
        'assigneer' => 'نام کاربری که مخاطب را اختصاص داده است',
    ],

    'workflows' => [
        'triggers' => [
            'created' => 'مخاطب ایجاد شد',
        ],
        'actions' => [
            'fields' => [
                'email_to_contact' => 'ایمیل مخاطب',
                'email_to_owner_email' => 'ایمیل مالک مخاطب',
                'email_to_creator_email' => 'ایمیل ایجادکننده مخاطب',
                'email_to_company' => 'شرکت اصلی مخاطب',
            ],
        ],
    ],

    'validation' => [
        'email' => [
            'unique' => 'مخاطب یا عضو تیمی با این ایمیل از قبل وجود دارد.',
        ],
        'phone' => [
            'unique' => 'مخاطبی با این شماره تلفن از قبل وجود دارد.',
        ],
    ],

    'empty_state' => [
        'title' => 'هنوز مخاطبی ایجاد نکرده‌اید.',
        'description' => 'اکنون سازمان‌دهی افراد را شروع کنید.',
    ],
];

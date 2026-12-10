<?php

return [
    'deal' => 'معامله',
    'deals' => 'معاملات',
    'create' => 'ایجاد معامله',
    'add' => 'افزودن معامله',
    'sort_by' => 'مرتب‌سازی معاملات بر اساس',
    'name' => 'نام معامله',
    'choose_or_create' => 'انتخاب یا ایجاد معامله',
    'add_products' => 'افزودن محصولات',
    'dont_add_products' => 'محصولات اضافه نشوند',
    'reopen' => 'بازگشایی',
    'won_date' => 'تاریخ برد',
    'lost_date' => 'تاریخ باخت',
    'status_related_filter_notice' => 'این قانون بیشتر هنگام فیلتر معاملات با وضعیت «:status» کاربرد دارد.',

    'status' => [
        'status' => 'وضعیت',
        'won' => 'برنده',
        'lost' => 'باخته',
        'open' => 'باز',
    ],

    'been_in_stage_time' => ':time در این مرحله بوده',
    'hasnt_been_in_stage' => 'این معامله هنوز در این مرحله نبوده است',
    'total_created' => 'مجموع ایجادشده',
    'total_assigned' => 'مجموع تخصیص‌یافته',
    'import' => 'ورود معاملات',
    'export' => 'خروجی معاملات',
    'import_in' => 'ورود معاملات در :pipeline',
    'total' => 'مجموع معاملات',
    'closed_deals' => 'معاملات بسته‌شده',
    'won_deals' => 'معاملات برنده',
    'open_deals' => 'معاملات باز',
    'lost_deals' => 'معاملات باخته',
    'forecast_amount' => 'مبلغ پیش‌بینی',
    'closed_amount' => 'مبلغ بسته‌شده',
    'dissociate' => 'جدا کردن معامله',
    'no_companies_associated' => 'این معامله به هیچ شرکتی مرتبط نیست.',
    'no_contacts_associated' => 'این معامله به هیچ مخاطبی مرتبط نیست.',
    'associate_with' => 'ارتباط معامله با :name',
    'associate_field_info' => 'از این فیلد برای مرتبط کردن معامله موجود به‌جای ایجاد معامله جدید استفاده کنید.',
    'create_with' => 'ایجاد معامله با :name',
    'already_associated' => 'این معامله از قبل با :with مرتبط است.',

    'lost_reasons' => [
        'lost_reason' => 'دلیل باخت',
        'lost_reasons' => 'دلایل باخت',
        'name' => 'نام',
        'choose_lost_reason' => 'یک دلیل باخت انتخاب کنید',
        'choose_lost_reason_or_enter' => 'دلیل باخت را انتخاب کنید یا دستی وارد کنید',
    ],

    'settings' => [
        'lost_reason_is_required' => 'دلیل باخت الزامی است',
        'lost_reason_is_required_info' => 'در صورت فعال بودن، کارشناسان فروش هنگام علامت‌گذاری معامله به‌عنوان باخته باید دلیل را انتخاب یا وارد کنند.',
        'allow_lost_reason_enter' => 'اجازه ورود دلیل باخت سفارشی به کارشناسان فروش',
        'allow_lost_reason_enter_info' => 'در صورت غیرفعال بودن، کارشناسان فقط می‌توانند از فهرست ازپیش‌تعریف‌شده دلایل باخت انتخاب کنند.',
    ],

    'cards' => [
        'by_stage' => 'معاملات بر اساس مرحله',
        'lost_in_stage' => 'مرحله معاملات باخته',
        'lost_in_stage_info' => 'ببینید معاملات بیشتر در کدام مرحله باخته می‌شوند. مراحل گزارش مربوط به مرحله معامله در زمان علامت باخت است.',
        'won_in_stage' => 'مرحله معاملات برنده',
        'won_in_stage_info' => 'ببینید معاملات بیشتر در کدام مرحله برنده می‌شوند. مراحل گزارش مربوط به مرحله معامله در زمان علامت برد است.',
        'closing' => 'معاملات در حال بستن',
        'closing_info' => 'معاملاتی که بر اساس دوره انتخابی و تاریخ بستن مورد انتظار پیش‌بینی می‌شوند بسته شوند؛ معاملات «برنده» یا «باخته» از فهرست خارج‌اند.',
        'recently_created' => 'معاملات تازه ایجادشده',
        'recently_modified' => 'معاملات تازه ویرایش‌شده',
        'won_by_revenue_by_month' => 'درآمد معاملات برنده بر اساس ماه',
        'won_by_date' => 'معاملات برنده بر اساس روز',
        'assigned_by_sale_agent' => 'معاملات تخصیص‌یافته بر اساس کارشناس فروش',
        'assigned_by_sale_agent_info' => 'تعداد کل معاملات تخصیص‌یافته به هر نماینده فروش، درآمد محتمل و درآمد محقق‌شده از معاملات بسته‌شده را ببینید.',
        'created_by_sale_agent' => 'معاملات ایجادشده بر اساس کارشناس فروش',
        'created_by_sale_agent_info' => 'ببینید کدام نمایندگان بیشترین معاملات را می‌سازند و چه درآمدی محتمل یا محقق شده است.',
        'recently_created_info' => 'نمایش :total معامله ایجادشده در :days روز اخیر، جدیدترین در بالا.',
        'recently_modified_info' => 'نمایش :total معامله ویرایش‌شده در :days روز اخیر.',
        'won_by_month' => 'معاملات برنده بر اساس ماه',
    ],

    'notifications' => [
        'assigned' => 'معامله :name توسط :user به شما تخصیص داده شد',
    ],

    'stage' => [
        'weighted_value' => ':weighted_total - :win_probability از :total',
        'changed_date' => 'تاریخ تغییر مرحله',
        'add' => 'افزودن مرحله جدید',
        'name' => 'نام مرحله',
        'win_probability' => 'احتمال برد',
        'delete_usage_warning' => 'این مرحله به معاملات مرتبط است و قابل حذف نیست.',
    ],

    'deal_amount' => 'مبلغ معامله',
    'deal_expected_close_date' => 'تاریخ بستن مورد انتظار معامله',

    'count' => [
        'all' => '۱ معامله | :count معامله',
        'open' => 'تعداد معاملات باز :resource',
        'won' => 'تعداد معاملات برنده :resource',
        'lost' => 'تعداد معاملات باخته :resource',
        'closed' => 'تعداد معاملات بسته‌شده :resource',
    ],

    'pipeline' => [
        'name' => 'نام قیف فروش',
        'pipeline' => 'قیف فروش',
        'pipelines' => 'قیف‌های فروش',
        'create' => 'ایجاد قیف فروش',
        'edit' => 'ویرایش قیف فروش',
        'updated' => 'قیف فروش با موفقیت به‌روزرسانی شد',
        'deleted' => 'قیف فروش با موفقیت حذف شد',
        'delete_primary_warning' => 'قیف فروش اصلی قابل حذف نیست.',
        'delete_usage_warning_deals' => 'این قیف فروش به معاملات مرتبط است و قابل حذف نیست.',
        'visibility_group' => [
            'primary_restrictions' => 'این قیف فروش اصلی است؛ بنابراین قابلیت مشاهده قابل تغییر نیست.',
        ],
        'reorder' => 'مرتب‌سازی مجدد قیف‌های فروش',
        'missing_stages' => 'این قیف فروش هیچ مرحله‌ای ندارد.',
    ],

    'actions' => [
        'change_stage' => 'تغییر مرحله',
        'mark_as_open' => 'علامت به‌عنوان باز',
        'mark_as_won' => 'علامت به‌عنوان برنده',
        'mark_as_lost' => 'علامت به‌عنوان باخته',
    ],

    'views' => [
        'all' => 'همه معاملات',
        'my' => 'معاملات من',
        'my_recently_assigned' => 'معاملات تازه تخصیص‌یافته به من',
        'created_this_month' => 'معاملات ایجادشده این ماه',
        'won' => 'معاملات برنده',
        'lost' => 'معاملات باخته',
        'open' => 'معاملات باز',
    ],

    'mail_placeholders' => [
        'assigneer' => 'نام کاربری که معامله را تخصیص داد',
    ],

    'workflows' => [
        'triggers' => [
            'status_changed' => 'تغییر وضعیت معامله',
            'stage_changed' => 'تغییر مرحله معامله',
            'created' => 'ایجاد معامله',
        ],

        'actions' => [
            'mark_associated_activities_as_complete' => 'علامت فعالیت‌های مرتبط به‌عنوان انجام‌شده',
            'mark_associated_deals_as_won' => 'علامت معاملات مرتبط به‌عنوان برنده',
            'mark_associated_deals_as_lost' => 'علامت معاملات مرتبط به‌عنوان باخته',
            'delete_associated_activities' => 'حذف فعالیت‌های مرتبط',

            'fields' => [
                'email_to_contact' => 'مخاطب اصلی معامله',
                'email_to_company' => 'شرکت اصلی معامله',
                'email_to_owner_email' => 'ایمیل مالک معامله',
                'email_to_creator_email' => 'ایمیل ایجادکننده معامله',
                'lost_reason' => 'با دلیل باخت زیر',
            ],
        ],
    ],

    'timeline' => [
        'stage' => [
            'moved' => ':user معامله را از مرحله :previous به :stage منتقل کرد',
        ],

        'marked_as_lost' => ':user معامله را با دلیل زیر به‌عنوان باخته علامت زد: :reason',
        'marked_as_won' => ':user معامله را به‌عنوان برنده علامت زد',
        'marked_as_open' => ':user معامله را به‌عنوان باز علامت زد',
    ],

    'metrics' => [
        'open' => 'معاملات باز',
    ],

    'empty_state' => [
        'title' => 'هنوز هیچ معامله‌ای ایجاد نکرده‌اید.',
        'description' => 'با ایجاد یک معامله جدید شروع کنید.',
    ],
];

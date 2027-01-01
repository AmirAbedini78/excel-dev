<?php

return [
    'forms' => 'فرم‌های وب',
    'form' => 'فرم وب',
    'created' => 'فرم وب با موفقیت افزوده شد.',
    'updated' => 'فرم وب با موفقیت به‌روز شد.',
    'deleted' => 'فرم وب با موفقیت حذف شد',
    'submission' => 'ارسال فرم وب',
    'total_submissions' => 'ارسال‌ها: :total',
    'editor' => 'ویرایشگر',
    'submit_options' => 'گزینه‌های ارسال',
    'info' => 'فرم‌های وب قابل سفارشی‌سازی بسازید که در وب‌سایت فعلی شما جاسازی شوند یا به‌صورت پیوند به اشتراک گذاشته شوند تا معاملات، مخاطبان و شرکت‌ها به‌صورت خودکار ایجاد شوند.',
    'inactive_info' => 'این فرم غیرفعال است؛ چون وارد شده‌اید می‌توانید پیش‌نمایش فرم را ببینید. اگر می‌خواهید فرم برای عموم در دسترس باشد، آن را فعال کنید.',
    'create' => 'ایجاد فرم وب',
    'active' => 'فعال',
    'title' => 'عنوان',
    'title_visibility_info' => 'عنوان برای بازدیدکنندگانی که فرم را پر می‌کنند دیده نمی‌شود.',
    'fields_action_required' => 'اقدام اضافی لازم است',
    'required_fields_needed' => 'برای ذخیره معاملات جدید باید حداقل فیلد ایمیل یا تلفن مخاطب را اضافه کنید.',
    'must_requires_fields' => 'برای ذخیره معاملات جدید، فرم وب باید حداقل فیلد ایمیل یا تلفن مخاطب را الزامی کند.',
    'non_optional_fields_required' => 'فیلدهای غیر اختیاری لازم است',
    'notifications' => 'اعلان‌ها',
    'notification_email_placeholder' => 'نشانی ایمیل را وارد کنید',
    'new_notification' => '+ افزودن ایمیل',
    'no_sections' => 'این فرم وب بخشی تعریف‌شده ندارد.',
    'style' => [
        'style' => 'سبک',
        'primary_color' => 'رنگ اصلی',
        'background_color' => 'رنگ پس‌زمینه',
        'logo' => 'نمایش لوگو در بالای فرم',
    ],

    'success_page' => [
        'success_page' => 'صفحه موفقیت',
        'success_page_info' => 'پس از ارسال این فرم توسط بازدیدکننده چه اتفاقی بیفتد؟',
        'thank_you_message' => 'نمایش پیام سپاسگزاری',
        'redirect' => 'هدایت به وب‌سایت دیگر',
        'title' => 'عنوان',
        'title_placeholder' => 'متن پیام موفقیت را وارد کنید.',
        'message' => 'پیام',
        'redirect_url' => 'URL وب‌سایت',
        'redirect_url_placeholder' => 'URL هدایت پس از ارسال فرم را وارد کنید.',
    ],

    'saving_preferences' => [
        'saving_preferences' => 'ترجیحات ذخیره',
        'deal_title_prefix' => 'پیشوند عنوان معامله',
        'deal_title_prefix_info' => 'برای هر معامله تازه‌ایجادشده از طریق فرم، نام معامله با متن واردشده در این فیلد پیشوند می‌گیرد تا راحت‌تر تشخیص داده شود.',
    ],

    'sections' => [
        'new' => 'افزودن بخش جدید',
        'type' => 'نوع بخش',

        'types' => [
            'input_field' => 'فیلد ورودی',
            'message' => 'پیام',
            'file' => 'فایل',
        ],

        'field' => [
            'resourceName' => 'فیلد برای',
        ],

        'introduction' => [
            'introduction' => 'مقدمه',
            'title' => 'عنوان',
            'message' => 'پیام',
        ],

        'message' => [
            'message' => 'پیام',
        ],

        'file' => [
            'file' => 'فایل',
            'files' => 'فایل‌ها',
            'multiple' => 'بارگذاری چند فایل مجاز باشد؟',
        ],

        'submit' => [
            'button' => 'دکمه ارسال',
            'default_text' => 'ارسال',
            'button_text' => 'متن دکمه',
            'spam_protected' => 'محافظت در برابر هرزنامه؟',
            'require_privacy_policy' => 'الزام موافقت با سیاست حریم خصوصی',
            'privacy_policy_url' => 'URL سیاست حریم خصوصی',
        ],

        'embed' => [
            'embed' => 'جاسازی',
            'share_via_link' => 'اشتراک از طریق پیوند',
            'embed_form_Website' => 'جاسازی فرم در وب‌سایت شما',
            'copy_code_snippet' => 'قطعه کد زیر را کپی کنید',
            'paste_code_form_location' => 'کد را دقیقاً جایی بچسبانید که می‌خواهید فرم در قالب یا ویرایشگر CMS ظاهر شود',
            'cms_snippet_editing_mode' => 'هنگام وارد کردن قطعه در CMS، مطمئن شوید در :editing_mode هستید.',
            'editing_mode' => 'حالت ویرایش',
            'iframe_protocol_requirement' => 'باید قطعه iframe را روی وب‌سایتی قرار دهید که همان پروتکل نصب شما را دارد؛ برای مثال اگر نصب فعلی از پروتکل URL نوع :uri_protocol استفاده می‌کند، باید iframe را در وب‌سایتی با پروتکل URL نوع :uri_protocol اضافه کنید؛ افزودن iframe با URL از نوع https روی نشانی غیر https مانع بارگذاری فرم می‌شود.',
            'snippet_code' => 'کد قطعه',
        ],
    ],
];

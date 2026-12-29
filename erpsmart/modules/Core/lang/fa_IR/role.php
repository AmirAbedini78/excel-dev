<?php

return [
    'permissions' => 'مجوزها',
    'role' => 'نقش',
    'roles' => 'نقش‌ها',
    'name' => 'نام',
    'create' => 'ایجاد نقش',
    'edit' => 'ویرایش نقش',
    'created' => 'نقش با موفقیت ایجاد شد',
    'updated' => 'نقش با موفقیت به‌روز شد',
    'deleted' => 'نقش با موفقیت حذف شد',

    'granted' => 'اعطا شد',
    'revoked' => 'لغو شد',

    'capabilities' => [
        'access' => 'دسترسی',
        'view' => 'مشاهده',
        'delete' => 'حذف',
        'bulk_delete' => 'حذف گروهی',
        'edit' => 'ویرایش',
        'all' => 'همه :resourceName',
        'owning_only' => 'فقط موارد تحت مالکیت',
    ],

    'view_non_authorized_after_record_create' => 'حساب شما مجاز به مشاهده این رکورد نیست چون مالک آن نیستید؛ پس از خروج از این صفحه دیگر به رکورد دسترسی نخواهید داشت.',

    'empty_state' => [
        'title' => 'نقشی وجود ندارد',
        'description' => 'با ایجاد یک نقش جدید شروع کنید.',
    ],
];

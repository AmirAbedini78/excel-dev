<?php

namespace Modules\AiBridge\Support;


/**
 * Spatie permissions that mirror root role permissions used by the shell.
 */
class SorPermissions
{
    public static function all(): array
    {
        $out = [
            'accounting.payroll.view' => 'مشاهده حقوق و دستمزد',
            'accounting.assets.view' => 'مشاهده دارایی ثابت',
            'accounting.production.view' => 'مشاهده تولید حسابداری',
            'accounting.production.manage' => 'مدیریت فرمول و دستور تولید صنعتی',
            'accounting.sales.manage' => 'پیش‌نویس فاکتور فروش',
            'accounting.purchase.manage' => 'پیش‌نویس فاکتور خرید',
            'accounting.vouchers.manage' => 'پیش‌نویس سند حسابداری',
            'accounting.treasury.manage' => 'پیش‌نویس دریافت و پرداخت',
            'accounting.settings.manage' => 'تنظیمات حسابداری شرکت',
            'production.manage' => 'مدیریت تولید',
            'trade.manage' => 'مدیریت بازرگانی',
            'workflow.manage' => 'مدیریت گردش کار',
            'workflow.approve' => 'تأیید مرحله گردش کار',
            'crm.manage' => 'مدیریت ارتباط با طرف‌حساب',
            'dashboard.view' => 'مشاهده تقویم میزکار',
            'companies.view' => 'مشاهده اطلاعات شرکت',
            'companies.create' => 'افزودن شرکت',
            'companies.update' => 'ویرایش اطلاعات شرکت',
            'daily.view' => 'مشاهده برنامه روزانه',
            'daily.create' => 'ایجاد برنامه روزانه',
            'daily.update' => 'ویرایش برنامه روزانه',
            'daily.delete' => 'حذف برنامه روزانه',
            'monthly.view' => 'مشاهده برنامه ماهانه',
            'monthly.create' => 'ایجاد برنامه ماهانه',
            'monthly.update' => 'ویرایش برنامه ماهانه',
            'monthly.delete' => 'حذف برنامه ماهانه',
            'custom_fields.manage' => 'مدیریت فیلدهای اضافی میزکار',
            'choices.manage' => 'مدیریت فهرست‌های انتخابی',
            'kanban.view' => 'مشاهده کانبان',
            'kanban.update' => 'جابه‌جایی کارت کانبان',
            'systems.view' => 'مشاهده سامانه‌های شرکت',
            'systems.update' => 'ویرایش سامانه‌های شرکت',
            'systems.secrets' => 'مشاهده رمز سامانه‌ها',
            'notes.view' => 'مشاهده نوت‌های ریشه',
            'notes.create' => 'افزودن نوت',
            'notes.update' => 'ویرایش نوت',
            'notes.delete' => 'حذف نوت',
            'phonebook.view' => 'مشاهده دفترچه تلفن ریشه',
            'phonebook.create' => 'ثبت تماس و پیگیری',
            'phonebook.update' => 'ویرایش تماس و پیگیری',
            'phonebook.delete' => 'حذف تماس و پیگیری',
            'files.view' => 'مشاهده لایبرری ریشه',
            'files.upload' => 'آپلود فایل لایبرری',
            'files.delete' => 'حذف فایل لایبرری',
            'files.attach' => 'اتچ فایل لایبرری',
            'shares.view' => 'مشاهده اشتراک‌گذاری',
            'shares.manage' => 'مدیریت اشتراک‌گذاری',
            'cache.manage' => 'مدیریت کارایی',
            'settings.manage' => 'مدیریت مرکز ماژول‌ها',
            'operations.view' => 'مشاهده مرکز عملیات',
            'inventory.manage' => 'ثبت رسید و موجودی انبار',
        ];

        try {
            SorForms::boot();
            foreach (\ErpSuiteDomain::entities() as $def) {
                if (! empty($def['canonical'])) {
                    continue;
                }
                $m = $def['module'];
                $out[$m.'.view'] ??= 'مشاهده '.$def['title'];
                $out[$m.'.manage'] ??= 'مدیریت '.$def['title'];
                if (! empty($def['approval'])) {
                    $out[$m.'.approve'] = 'تأیید '.$def['title'];
                }
            }
            foreach (\EnterpriseDomain::groups() as $group => $def) {
                $out['enterprise.'.$group.'.view'] = 'مشاهده '.$def['title'];
                $out['enterprise.'.$group.'.manage'] = 'مدیریت '.$def['title'];
                $out['enterprise.'.$group.'.approve'] = 'تأیید '.$def['title'];
            }
        } catch (\Throwable) {
        }

        return $out;
    }
}

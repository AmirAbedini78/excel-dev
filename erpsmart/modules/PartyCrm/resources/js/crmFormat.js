import { displayDate, faDigits } from '@/Core/utils/jalali'

export function money(value) {
  const amount = Number(value || 0)
  return `${faDigits(amount.toLocaleString('en-US'))} ریال`
}

export function dateLabel(value) {
  if (!value) return '—'
  return displayDate(value) || value
}

export function natureLabel(nature) {
  return { debtor: 'بدهکار', creditor: 'بستانکار', settled: 'تسویه' }[nature] || nature || '—'
}

export function bucketLabel(bucket) {
  return { overdue: 'عقب‌افتاده', today: 'امروز', upcoming: 'آینده' }[bucket] || bucket || '—'
}

export const errorLabels = {
  permission_denied: 'نقش کاربر نگاشت‌شده در هسته اجازه مشاهده CRM را ندارد.',
  erpsmart_permission_denied: 'مجوز ErpSmart برای مشاهده این بخش را ندارید.',
  scope_unmapped: 'نگاشت فعال کاربر به شرکت اکسل ثبت نشده است.',
  scope_required: 'برای دیدن رکوردها یک شرکت نگاشت‌شده انتخاب کنید.',
  membership_revoked: 'عضویت کاربر نگاشت‌شده در فضای کاری لغو شده است.',
  company_forbidden: 'شرکت نگاشت‌شده در دسترس نیست.',
  actor_inactive: 'بازیگر نگاشت‌شده غیرفعال است.',
  workspace_inactive: 'فضای کاری نگاشت‌شده غیرفعال است.',
  crm_party_not_found: 'مشتری در شرکت فعال پیدا نشد.',
  company_not_found: 'شرکت فعال پیدا نشد.',
}

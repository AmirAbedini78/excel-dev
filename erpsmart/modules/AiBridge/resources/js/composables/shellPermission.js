export const shellErrorLabels = {
  erpsmart_permission_denied: 'مجوز ErpSmart برای مشاهده این بخش را ندارید.',
  permission_denied: 'نقش کاربر نگاشت‌شده در هسته اجازه مشاهده این رکوردها را ندارد.',
  scope_unmapped: 'نگاشت فعال کاربر به شرکت اکسل ثبت نشده است.',
  scope_required: 'برای دیدن رکوردها یک شرکت نگاشت‌شده انتخاب کنید.',
  membership_revoked: 'عضویت کاربر نگاشت‌شده در فضای کاری لغو شده است.',
  company_forbidden: 'شرکت نگاشت‌شده در دسترس نیست.',
  actor_inactive: 'بازیگر نگاشت‌شده غیرفعال است.',
  workspace_inactive: 'فضای کاری نگاشت‌شده غیرفعال است.',
}

export function shellErrorMessage(code, fallback = '') {
  if (!code) return fallback
  return shellErrorLabels[code] || fallback || String(code)
}

export function bindingDenialCode(bindings) {
  const rows = Array.isArray(bindings) ? bindings : []
  const usable = rows.filter(row => row.usable)
  if (usable.length) return ''
  if (!rows.length) return 'scope_unmapped'
  const reasons = rows.map(row => row.reason).filter(Boolean)
  for (const code of ['membership_revoked', 'scope_unmapped', 'company_forbidden', 'actor_inactive', 'workspace_inactive']) {
    if (reasons.includes(code)) return code
  }
  return 'scope_unmapped'
}

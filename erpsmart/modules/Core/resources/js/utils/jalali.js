/**
 * Jalali conversion for operator display/input.
 * Canonical values stay Gregorian Y-m-d. Persian digits are display-only.
 */
import getLocale from './getLocale'

const FA_DIGITS = '۰۱۲۳۴۵۶۷۸۹'
const AR_DIGITS = '٠١٢٣٤٥٦٧٨٩'

export function enDigits(value) {
  return String(value ?? '').replace(/[۰-۹٠-٩]/g, ch => {
    const fa = FA_DIGITS.indexOf(ch)
    if (fa >= 0) return String(fa)
    const ar = AR_DIGITS.indexOf(ch)
    return ar >= 0 ? String(ar) : ch
  })
}

export function faDigits(value) {
  return String(value ?? '').replace(/\d/g, d => FA_DIGITS[d])
}

export function usesJalaliDisplay() {
  return String(getLocale() || '')
    .toLowerCase()
    .startsWith('fa')
}

export function tehranTodayGregorian() {
  return new Intl.DateTimeFormat('en-CA', {
    timeZone: 'Asia/Tehran',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
  }).format(new Date())
}

export function isDateOnly(value) {
  return typeof value === 'string' && /^\d{4}-\d{2}-\d{2}$/.test(enDigits(value).trim())
}

export const JALALI_MONTHS = ['فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند']
export const JALALI_WEEKDAYS = ['شنبه', 'یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه']

export function jalaliMonthLength(jy, jm) {
  if (jm <= 6) return 31
  if (jm <= 11) return 30
  return isLeapJalali(jy) ? 30 : 29
}

function isLeapJalali(jy) {
  const breaks = [-61, 9, 38, 199, 426, 686, 756, 818, 1111, 1181, 1210, 1635, 2060, 2097, 2192, 2262, 2324, 2394, 2456, 3178]
  const bl = breaks.length
  const gy = jy + 621
  let leapJ = -14
  let jp = breaks[0]
  let jump = 0
  for (let i = 1; i < bl; i++) {
    const jm = breaks[i]
    jump = jm - jp
    if (jy < jm) break
    leapJ += Math.floor(jump / 33) * 8 + Math.floor((jump % 33) / 4)
    jp = jm
  }
  let n = jy - jp
  leapJ += Math.floor(n / 33) * 8 + Math.floor(((n % 33) + 3) / 4)
  if (jump % 33 === 4 && jump - n === 4) leapJ++
  const leapG = Math.floor(gy / 4) - Math.floor((Math.floor(gy / 100) + 1) * 3 / 4) - 150
  if (jump - n < 6) n = n - jump + Math.floor((jump + 4) / 33) * 33
  let leap = (((n + 1) % 33) - 1) % 4
  if (leap === -1) leap = 4
  return leap === 0
}

function toGregorian(jy, jm, jd) {
  jy += 1595
  let days = -355668 + 365 * jy + Math.floor(jy / 33) * 8 + Math.floor(((jy % 33) + 3) / 4) + jd
  for (let i = 1; i < jm; ++i) days += i < 7 ? 31 : 30
  let gy = 400 * Math.floor(days / 146097)
  days %= 146097
  if (days > 36524) {
    gy += 100 * Math.floor(--days / 36524)
    days %= 36524
    if (days >= 365) days++
  }
  gy += 4 * Math.floor(days / 1461)
  days %= 1461
  if (days > 365) {
    gy += Math.floor((days - 1) / 365)
    days = (days - 1) % 365
  }
  let gd = days + 1
  const salA = [0, 31, (gy % 4 === 0 && gy % 100 !== 0) || gy % 400 === 0 ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31]
  let gm = 1
  for (; gm <= 12 && gd > salA[gm]; gm++) gd -= salA[gm]
  return [gy, gm, gd]
}

function toJalali(gy, gm, gd) {
  const gdm = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334]
  const gy2 = gm > 2 ? gy + 1 : gy
  let days = 355666 + 365 * gy + Math.floor((gy2 + 3) / 4) - Math.floor((gy2 + 99) / 100) + Math.floor((gy2 + 399) / 400) + gd + gdm[gm - 1]
  let jy = -1595 + 33 * Math.floor(days / 12053)
  days %= 12053
  jy += 4 * Math.floor(days / 1461)
  days %= 1461
  if (days > 365) {
    jy += Math.floor((days - 1) / 365)
    days = (days - 1) % 365
  }
  let jm
  let jd
  if (days < 186) {
    jm = 1 + Math.floor(days / 31)
    jd = 1 + (days % 31)
  } else {
    jm = 7 + Math.floor((days - 186) / 30)
    jd = 1 + ((days - 186) % 30)
  }
  return [jy, jm, jd]
}

function pad(n) {
  return String(n).padStart(2, '0')
}

export function gregorianToJalali(value) {
  const raw = enDigits(String(value ?? '')).trim()
  const m = raw.match(/^(\d{4})-(\d{2})-(\d{2})$/)
  if (!m) return ''
  const gy = Number(m[1])
  const gm = Number(m[2])
  const gd = Number(m[3])
  const dt = new Date(Date.UTC(gy, gm - 1, gd))
  if (dt.getUTCFullYear() !== gy || dt.getUTCMonth() !== gm - 1 || dt.getUTCDate() !== gd) return ''
  const [jy, jm, jd] = toJalali(gy, gm, gd)
  return `${jy}/${pad(jm)}/${pad(jd)}`
}

export function parseJalali(value) {
  const raw = enDigits(String(value ?? ''))
    .trim()
    .replace(/[-.\s]/g, '/')
  const m = raw.match(/^(13|14)\d{2}\/(\d{1,2})\/(\d{1,2})$/)
  if (!m) return null
  const [jy, jm, jd] = raw.split('/').map(Number)
  if (jm < 1 || jm > 12 || jd < 1 || jd > jalaliMonthLength(jy, jm)) return null
  const [gy, gm, gd] = toGregorian(jy, jm, jd)
  return `${gy}-${pad(gm)}-${pad(gd)}`
}

/** Parse Jalali or canonical Y-m-d. Datetime/TZ strings are rejected. */
export function parseOperatorDate(value) {
  const raw = enDigits(String(value ?? '')).trim()
  if (!raw) return ''
  if (/[T\s:+Z]/i.test(raw) || raw.length > 10) return null
  const jalali = parseJalali(raw)
  if (jalali) return jalali
  if (/^\d{4}-\d{2}-\d{2}$/.test(raw) && gregorianToJalali(raw)) return raw
  return null
}

export function displayDate(value) {
  if (value === null || value === undefined || value === '') return value
  const raw = String(value)
  const dateOnly = isDateOnly(raw) ? enDigits(raw).trim() : parseOperatorDate(raw)
  if (!dateOnly) return raw
  if (!usesJalaliDisplay()) return dateOnly
  const jalali = gregorianToJalali(dateOnly)
  return jalali ? faDigits(jalali) : raw
}

export function looksLikeDateField(key, value) {
  if (typeof value !== 'string') return false
  if (isDateOnly(value)) return true
  return /(^|_)(date|deadline|due)(_|$)/i.test(String(key || '')) && Boolean(parseOperatorDate(value) || isDateOnly(value))
}

export function jalaliPartsFromGregorian(value) {
  const jalali = gregorianToJalali(isDateOnly(value) ? enDigits(String(value)).trim() : parseOperatorDate(value) || '')
  if (!jalali) return null
  const [jy, jm, jd] = jalali.split('/').map(Number)
  return { jy, jm, jd, jalali }
}

export function gregorianFromJalali(jy, jm, jd) {
  return parseJalali(`${jy}/${jm}/${jd}`)
}

export function jalaliHeader(jy, jm) {
  return `${JALALI_MONTHS[jm - 1] || ''} ${faDigits(String(jy))}`.trim()
}

export function shiftJalaliMonth(jy, jm, delta) {
  let year = Number(jy)
  let month = Number(jm) + Number(delta)
  while (month < 1) {
    month += 12
    year -= 1
  }
  while (month > 12) {
    month -= 12
    year += 1
  }
  return { jy: year, jm: month }
}

/** Saturday-start weekday index: Saturday=0 … Friday=6. Date-only, no TZ shift. */
export function saturdayWeekOffset(ymd) {
  const raw = enDigits(String(ymd ?? '')).trim()
  const m = raw.match(/^(\d{4})-(\d{2})-(\d{2})$/)
  if (!m) return 0
  const utcDay = new Date(Date.UTC(Number(m[1]), Number(m[2]) - 1, Number(m[3]))).getUTCDay()
  return (utcDay + 1) % 7
}

export function jalaliMonthCells(jy, jm) {
  const first = gregorianFromJalali(jy, jm, 1)
  const offset = first ? saturdayWeekOffset(first) : 0
  const length = jalaliMonthLength(jy, jm)
  const cells = []
  for (let i = 0; i < offset; i++) cells.push(null)
  for (let day = 1; day <= length; day++) {
    cells.push({ day, ymd: gregorianFromJalali(jy, jm, day) })
  }
  return cells
}

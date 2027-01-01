const SCALE = 2
const TOMAN_FACTOR = 10

const NON_MONEY_EXACT = new Set([
  'quantity',
  'qty',
  'received_qty',
  'accepted_qty',
  'planned_qty',
  'actual_qty',
  'output_qty',
  'quantity_per',
  'package_count',
  'work_days',
  'step_no',
  'line_no',
  'current_step',
  'due_hours',
  'minutes',
  'decimal_places',
  'probability',
  'scrap_percent',
  'tax_percent',
  'waste_percent',
  'discount_pct',
  'min_stock',
  'max_stock',
  'gross_weight_kg',
  'fx_rate_to_irr',
])

export function isExplicitIrrKey(key) {
  if (key === 'fx_rate_to_irr' || String(key).includes('fx_rate')) {
    return false
  }
  return /_irr$/.test(String(key))
}

export function isLedgerMoneyKey(key) {
  const name = String(key)
  if (name.endsWith('_id') || NON_MONEY_EXACT.has(name)) {
    return false
  }
  if (isExplicitIrrKey(name)) {
    return true
  }
  if (
    /^(amount|unit_price|discount_amount|debit|credit|open_amount|unallocated_amount|credit_limit|opening_balance|line_total|acquisition_cost|gross_total|net_amount|total_amount)$/.test(
      name
    )
  ) {
    return true
  }
  if (
    /^(total_debit|total_credit|total_before_discount|discount_total|tax_total|net_total)$/.test(name)
  ) {
    return true
  }
  if (/_total$/.test(name)) {
    return true
  }
  if (/^total_/.test(name)) {
    return true
  }
  return /(_amount|_cost|purchase_price_\d)$/.test(name)
}

function toScaled(decimalStr) {
  const s = String(decimalStr).trim()
  const m = s.match(/^(0|[1-9]\d{0,11})(?:\.(\d{1,2}))?$/)
  if (!m) {
    return null
  }
  const whole = Number(m[1])
  const frac = String(m[2] ?? '')
    .padEnd(SCALE, '0')
    .slice(0, SCALE)
  return whole * 100 + Number(frac)
}

function scaledToFixed(units) {
  if (!Number.isFinite(units)) {
    return ''
  }
  const whole = Math.floor(units / 100)
  const frac = Math.abs(units % 100)
  return `${whole}.${String(frac).padStart(2, '0')}`
}

export function storedIrrToDisplayAmount(storedIrr, displayCurrency = 'IRR', attribute = null) {
  if (storedIrr === null || storedIrr === undefined || storedIrr === '') {
    return ''
  }
  const scaled = toScaled(storedIrr)
  if (scaled === null) {
    return ''
  }
  const cur =
    attribute && isExplicitIrrKey(attribute)
      ? 'IRR'
      : String(displayCurrency || 'IRR').toUpperCase() === 'TOMAN'
        ? 'TOMAN'
        : 'IRR'
  if (cur === 'IRR') {
    return scaledToFixed(scaled)
  }
  if (scaled % TOMAN_FACTOR !== 0) {
    return ''
  }
  return scaledToFixed(scaled / TOMAN_FACTOR)
}

export function displayInputToStoredIrr(displayInput, displayCurrency = 'IRR', attribute = null) {
  const raw = String(displayInput).trim()
  if (raw === '') {
    return ''
  }
  const cur =
    attribute && isExplicitIrrKey(attribute)
      ? 'IRR'
      : String(displayCurrency || 'IRR').toUpperCase() === 'TOMAN'
        ? 'TOMAN'
        : 'IRR'
  if (cur === 'IRR') {
    const scaled = toScaled(raw)
    return scaled === null ? raw : scaledToFixed(scaled)
  }
  const tomanScaled = toScaled(raw)
  if (tomanScaled === null) {
    return raw
  }
  return scaledToFixed(tomanScaled * TOMAN_FACTOR)
}

export function formatIranLedgerMoney(value, displayCurrency = 'IRR', attribute = null) {
  if (value === null || value === undefined || value === '') {
    return '—'
  }
  const amount = storedIrrToDisplayAmount(value, displayCurrency, attribute)
  if (amount === '') {
    return '—'
  }
  const cur =
    attribute && isExplicitIrrKey(attribute)
      ? 'IRR'
      : String(displayCurrency || 'IRR').toUpperCase() === 'TOMAN'
        ? 'TOMAN'
        : 'IRR'
  const label = cur === 'TOMAN' ? 'تومان' : 'ریال'
  const parts = amount.split('.')
  const whole = Number(parts[0])
  const formatted =
    Number.isFinite(whole) && parts.length === 2
      ? `${whole.toLocaleString('fa-IR')}.${parts[1]}`
      : amount
  return `${formatted} ${label}`
}

export function iranMoneyUnitLabel(displayCurrency = 'IRR', attribute = null) {
  if (attribute && isExplicitIrrKey(attribute)) {
    return 'ریال'
  }
  return String(displayCurrency || 'IRR').toUpperCase() === 'TOMAN' ? 'تومان' : 'ریال'
}
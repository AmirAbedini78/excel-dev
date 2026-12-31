import { ref } from 'vue'

import { bindingDenialCode, shellErrorMessage } from './shellPermission'

// Shared for the lifetime of the SPA so each page does not refetch the binding list.
const bindings = ref([])
const workspaceId = ref('')
const companyId = ref('')
const moneyDisplay = ref(null)
const scopeError = ref('')
const persisted = ref('')
let loaded = false
let inflight = null

export function useShellScope() {
  const usable = () => bindings.value.filter((row) => row.usable)

  async function fetchScope() {
    const { data } = await Innoclapps.request('/aibridge/scope')
    bindings.value = Array.isArray(data.bindings) ? data.bindings : []
    persisted.value = data.workspace_id && data.company_id ? `${data.workspace_id}:${data.company_id}` : ''
    moneyDisplay.value = data.money || null
    loaded = true
  }

  async function loadScope(force = false) {
    scopeError.value = ''
    if (!loaded || force === true) {
      inflight = inflight || fetchScope().finally(() => {
        inflight = null
      })
      await inflight
    }
    const rows = usable()
    const key = (row) => `${row.workspace_id}:${row.company_id}`
    const current = `${workspaceId.value}:${companyId.value}`
    const pick = rows.find((row) => key(row) === current)
      || rows.find((row) => key(row) === persisted.value)
      || (rows.length === 1 ? rows[0] : null)
    if (pick) {
      workspaceId.value = String(pick.workspace_id)
      companyId.value = String(pick.company_id)
      return
    }
    workspaceId.value = ''
    companyId.value = ''
    if (!rows.length) {
      scopeError.value = shellErrorMessage(bindingDenialCode(bindings.value))
    }
  }

  function scopeParams() {
    const workspace = Number(workspaceId.value)
    const company = Number(companyId.value)
    if (!workspace || !company) {
      throw new Error('scope_required')
    }
    return { workspace_id: workspace, company_id: company }
  }

  function choose(value) {
    const [workspace, company] = String(value || '').split(':')
    workspaceId.value = workspace || ''
    companyId.value = company || ''
  }

  function setMoneyContext(money) {
    moneyDisplay.value = money || null
  }

  return {
    bindings,
    workspaceId,
    companyId,
    moneyDisplay,
    scopeError,
    persisted,
    loadScope,
    scopeParams,
    choose,
    usable,
    setMoneyContext,
  }
}

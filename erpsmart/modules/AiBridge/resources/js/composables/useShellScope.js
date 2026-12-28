import { ref } from 'vue'

export function useShellScope() {
  const bindings = ref([])
  const workspaceId = ref('')
  const companyId = ref('')
  const scopeError = ref('')
  const persisted = ref('')

  const usable = () => bindings.value.filter((row) => row.usable)

  async function loadScope() {
    scopeError.value = ''
    const { data } = await Innoclapps.request('/aibridge/scope')
    bindings.value = Array.isArray(data.bindings) ? data.bindings : []
    persisted.value = data.workspace_id && data.company_id ? `${data.workspace_id}:${data.company_id}` : ''
    const rows = usable()
    const still = rows.find((row) => String(row.workspace_id) === String(workspaceId.value) && String(row.company_id) === String(companyId.value))
    if (still) {
      return
    }
    if (rows.length === 1) {
      workspaceId.value = String(rows[0].workspace_id)
      companyId.value = String(rows[0].company_id)
      return
    }
    workspaceId.value = ''
    companyId.value = ''
    if (!rows.length) {
      scopeError.value = 'نگاشت فعال کاربر به شرکت اکسل ثبت نشده است.'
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

  return { bindings, workspaceId, companyId, scopeError, persisted, loadScope, scopeParams, choose, usable }
}

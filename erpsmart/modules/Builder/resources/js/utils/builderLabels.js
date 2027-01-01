import { useI18n } from 'vue-i18n'

export function useBuilderLabels() {
  const { t, te } = useI18n()

  function tokenLabel(group, token) {
    if (token === null || token === undefined || token === '') {
      return token
    }

    const path = `core::builder.${group}.${token}`

    return te(path) ? t(path) : String(token)
  }

  function reportFieldLabel(field) {
    return tokenLabel('report_fields', field)
  }

  return { t, te, tokenLabel, reportFieldLabel }
}

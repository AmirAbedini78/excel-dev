import { computed } from 'vue'

import { useShellScope } from '@/AiBridge/composables/useShellScope'

/** Active SoR ledger display currency; IRR when shell money context is missing. */
export function useIranLedgerDisplayCurrency() {
  const { moneyDisplay } = useShellScope()

  return computed(() => moneyDisplay.value?.display_currency || 'IRR')
}
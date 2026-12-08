import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useFinanceStore } from 'src/stores/modules/financeStore'
import {
  emptyFinanceFilters,
  filtersFromQuery,
  FinanceFilterState,
  queryFromFilters,
  sameFilters,
  sameLocationQuery
} from 'src/utils/Finance/filters'

export function useFinanceFilters () {
  const route = useRoute()
  const router = useRouter()
  const store = useFinanceStore()
  const filters = ref<FinanceFilterState>(emptyFinanceFilters())
  let applying = false
  let started = false

  const transactionId = computed(() => {
    const value = route.query.transaction
    const raw = Array.isArray(value) ? value[0] : value
    return typeof raw === 'string' && /^\d+$/.test(raw) ? raw : null
  })

  function apply (next: FinanceFilterState, reload: boolean): void {
    filters.value = next
    store.applyFilters({
      direction: next.direction,
      correspondentIds: next.correspondentIds,
      operationTypeIds: next.operationTypeIds,
      spendingCategoryIds: next.spendingCategoryIds,
      dateFrom: next.dateFrom,
      dateTo: next.dateTo
    })

    if (reload) void store.load()
  }

  function publish (next: FinanceFilterState): void {
    apply(next, true)
    const query = queryFromFilters(next, transactionId.value)
    if (sameLocationQuery(route.query, query)) return

    applying = true
    void router.replace({ query }).finally(() => {
      applying = false
    })
  }

  function setTransaction (id: string | null): void {
    const query = queryFromFilters(filters.value, id)
    if (sameLocationQuery(route.query, query)) return

    applying = true
    void router.replace({ query }).finally(() => {
      applying = false
    })
  }

  watch(() => route.fullPath, () => {
    if (applying) return

    const next = filtersFromQuery(route.query)
    const changed = !sameFilters(filters.value, next)
    const initial = !started
    started = true

    if (!changed && !initial) return

    apply(next, true)
  }, { immediate: true })

  return {
    filters,
    transactionId,
    publish,
    setTransaction
  }
}

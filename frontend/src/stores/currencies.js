import { defineStore } from 'pinia'
import { ref } from 'vue'
import { currenciesApi, unwrapData } from '@/services/api'

export const useCurrenciesStore = defineStore('currencies', () => {
  const currencies = ref([])
  const loading    = ref(false)

  async function fetchCurrencies() {
    if ((currencies.value ?? []).length) return

    loading.value = true
    try {
      const res        = await currenciesApi.list()
      const data = unwrapData(res)
      currencies.value = Array.isArray(data) ? data : []
    } finally {
      loading.value = false
    }
  }

  return { currencies, loading, fetchCurrencies }
})

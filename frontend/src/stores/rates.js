import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import { ratesApi, unwrapData } from '@/services/api'

export const useRatesStore = defineStore('rates', () => {
  const rates         = ref([])
  const nbuRates      = ref([])
  const loading       = ref(false)
  const loadingNbu    = ref(false)
  const error         = ref(null)

  // Active filters
  const selectedBanks      = ref([])
  const selectedCurrencies = ref([])

  const filteredRates = computed(() => {
    let result = Array.isArray(rates.value) ? rates.value : []

    if (selectedCurrencies.value.length) {
      result = result.filter(r => selectedCurrencies.value.includes(r.currency_code))
    }

    return result
  })

  // Group rates by currency for easy table rendering
  const ratesByCurrency = computed(() => {
    const map = {}
    filteredRates.value.forEach(rate => {
      if (!map[rate.currency_code]) {
        map[rate.currency_code] = []
      }
      map[rate.currency_code].push(rate)
    })
    return map
  })

  async function fetchRates() {
    loading.value = true
    error.value   = null
    try {
      const params = {}
      if (selectedBanks.value.length)      params['banks[]']      = selectedBanks.value
      if (selectedCurrencies.value.length) params['currencies[]'] = selectedCurrencies.value

      const res   = await ratesApi.list(params)
      const data = unwrapData(res)
      rates.value = Array.isArray(data) ? data : []
    } catch (e) {
      error.value = e.message
    } finally {
      loading.value = false
    }
  }

  async function fetchNbuRates() {
    loadingNbu.value = true
    try {
      const res      = await ratesApi.nbu()
      const data = unwrapData(res)
      nbuRates.value = Array.isArray(data) ? data : []
    } catch (e) {
      console.error('NBU rates fetch failed:', e.message)
    } finally {
      loadingNbu.value = false
    }
  }

  function setFilters({ banks, currencies }) {
    if (banks !== undefined)      selectedBanks.value      = banks
    if (currencies !== undefined) selectedCurrencies.value = currencies
  }

  return {
    rates,
    nbuRates,
    loading,
    loadingNbu,
    error,
    selectedBanks,
    selectedCurrencies,
    filteredRates,
    ratesByCurrency,
    fetchRates,
    fetchNbuRates,
    setFilters,
  }
})

import { defineStore } from 'pinia'
import { ref } from 'vue'
import { banksApi, unwrapData } from '@/services/api'

export const useBanksStore = defineStore('banks', () => {
  const banks   = ref([])
  const loading = ref(false)
  const error   = ref(null)

  async function fetchBanks() {
    if ((banks.value ?? []).length) return

    loading.value = true
    error.value   = null
    try {
      const res   = await banksApi.list()
      const data = unwrapData(res)
      banks.value = Array.isArray(data) ? data : []
    } catch (e) {
      error.value = e.message
    } finally {
      loading.value = false
    }
  }

  return { banks, loading, error, fetchBanks }
})

import { defineStore } from 'pinia'
import { ref } from 'vue'
import { branchesApi, unwrapData } from '@/services/api'

export const useBranchesStore = defineStore('branches', () => {
  const branches      = ref([])
  const loading       = ref(false)
  const error         = ref(null)
  const userLocation  = ref(null)
  const locationError = ref(null)

  async function requestLocation() {
    return new Promise((resolve, reject) => {
      if (!navigator.geolocation) {
        locationError.value = 'Геолокація не підтримується вашим браузером'
        reject(new Error(locationError.value))
        return
      }

      navigator.geolocation.getCurrentPosition(
        (pos) => {
          userLocation.value = {
            lat: pos.coords.latitude,
            lng: pos.coords.longitude,
          }
          resolve(userLocation.value)
        },
        () => {
          locationError.value = 'Не вдалося визначити місцезнаходження'
          reject(new Error(locationError.value))
        }
      )
    })
  }

  async function fetchNearest({ lat, lng, radius = 5, bank = null } = {}) {
    loading.value = true
    error.value   = null
    try {
      const params = { lat, lng, radius }
      if (bank) params.bank = bank

      const res      = await branchesApi.nearest(params)
      const data = unwrapData(res)
      branches.value = Array.isArray(data) ? data : []
    } catch (e) {
      error.value = e.message
    } finally {
      loading.value = false
    }
  }

  async function locateAndFetch(options = {}) {
    try {
      const location = userLocation.value ?? await requestLocation()
      await fetchNearest({ ...location, ...options })
    } catch (e) {
      error.value = e.message
    }
  }

  return {
    branches,
    loading,
    error,
    userLocation,
    locationError,
    requestLocation,
    fetchNearest,
    locateAndFetch,
  }
})

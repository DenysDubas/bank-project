import axios from 'axios'

export function unwrapData(payload) {
  if (payload == null) return payload
  if (Array.isArray(payload)) return payload
  if (typeof payload === 'object' && 'data' in payload) return payload.data
  return payload
}

const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL || '/api/v1',
  headers: { 'Accept': 'application/json' },
  timeout: 15000,
})

api.interceptors.response.use(
  (response) => response.data,
  (error) => {
    const message = error.response?.data?.message || error.message || 'Щось пішло не так'
    return Promise.reject(new Error(message))
  }
)

export const banksApi = {
  list:   ()     => api.get('/banks'),
  detail: (slug) => api.get(`/banks/${slug}`),
}

export const ratesApi = {
  list:    (params) => api.get('/rates', { params }),
  nbu:     ()       => api.get('/rates/nbu'),
  history: (params) => api.get('/rates/history', { params }),
}

export const branchesApi = {
  nearest: (params) => api.get('/branches/nearest', { params }),
}

export const currenciesApi = {
  list: () => api.get('/currencies'),
}

export default api

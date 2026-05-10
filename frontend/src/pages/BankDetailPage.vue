<template>
  <div>
    <RouterLink to="/banks" class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-primary-600 mb-6">
      ← Назад до банків
    </RouterLink>

    <LoadingSpinner v-if="loading" />
    <ErrorAlert v-else-if="error" :message="error" />

    <template v-else-if="bank">
      <!-- Header -->
      <div class="card p-6 mb-6 flex flex-col sm:flex-row gap-4 items-start">
        <img
          v-if="bank.logo"
          :src="bank.logo"
          :alt="bank.name"
          class="w-20 h-20 rounded-xl object-contain border border-gray-100 bg-white p-2 shrink-0"
        />
        <div class="flex-1">
          <div class="flex flex-wrap items-center gap-3 mb-2">
            <h1 class="text-2xl font-bold text-gray-900">{{ bank.name }}</h1>
            <StarRating :rating="bank.rating" :showValue="true" />
          </div>
          <p v-if="bank.description" class="text-gray-600 text-sm mb-3">{{ bank.description }}</p>
          <div class="flex flex-wrap gap-4 text-sm text-gray-500">
            <a v-if="bank.website" :href="bank.website" target="_blank" class="text-primary-600 hover:underline">🌐 {{ bank.website }}</a>
            <span v-if="bank.phone">📞 {{ bank.phone }}</span>
            <span v-if="bank.email">✉️ {{ bank.email }}</span>
            <span v-if="bank.legal_address">📍 {{ bank.legal_address }}</span>
          </div>
        </div>
      </div>

      <!-- Rates table -->
      <div class="card mb-6">
        <div class="px-6 py-4 border-b border-gray-100">
          <h2 class="text-lg font-semibold text-gray-900">Поточні курси валют</h2>
        </div>
        <div v-if="bank.rates?.length" class="overflow-x-auto">
          <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-500 text-xs uppercase tracking-wide">
              <tr>
                <th class="px-6 py-3 text-left">Валюта</th>
                <th class="px-6 py-3 text-right">Купівля</th>
                <th class="px-6 py-3 text-right">Продаж</th>
                <th class="px-6 py-3 text-right hidden sm:table-cell">Оновлено</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
              <tr v-for="rate in bank.rates" :key="rate.id" class="hover:bg-gray-50">
                <td class="px-6 py-4 font-medium text-gray-900">
                  <span class="inline-flex items-center gap-2">
                    <span class="text-base">{{ currencyFlag(rate.currency_code) }}</span>
                    {{ rate.currency_code }}
                  </span>
                </td>
                <td class="px-6 py-4 text-right text-green-600 font-medium">
                  {{ rate.buy ? formatRate(rate.buy) : '—' }}
                </td>
                <td class="px-6 py-4 text-right text-red-500 font-medium">
                  {{ rate.sell ? formatRate(rate.sell) : '—' }}
                </td>
                <td class="px-6 py-4 text-right text-gray-400 hidden sm:table-cell">
                  {{ formatDate(rate.fetched_at) }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <p v-else class="px-6 py-4 text-gray-400 text-sm">Курси відсутні</p>
      </div>

      <!-- Branches -->
      <div class="card">
        <div class="px-6 py-4 border-b border-gray-100">
          <h2 class="text-lg font-semibold text-gray-900">
            Відділення
            <span class="ml-2 badge bg-gray-100 text-gray-600">{{ bank.branches?.length ?? 0 }}</span>
          </h2>
        </div>
        <div v-if="bank.branches?.length" class="divide-y divide-gray-100 max-h-80 overflow-y-auto">
          <div v-for="branch in bank.branches" :key="branch.id" class="px-6 py-3 hover:bg-gray-50">
            <p class="text-sm font-medium text-gray-800">{{ branch.name }}</p>
            <p class="text-xs text-gray-500 mt-0.5">{{ branch.address }}</p>
            <p v-if="branch.phone" class="text-xs text-gray-400">{{ branch.phone }}</p>
          </div>
        </div>
        <p v-else class="px-6 py-4 text-gray-400 text-sm">Відділення не знайдено</p>
      </div>
    </template>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRoute, RouterLink } from 'vue-router'
import { banksApi, unwrapData } from '@/services/api'
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue'
import ErrorAlert    from '@/components/ui/ErrorAlert.vue'
import StarRating    from '@/components/ui/StarRating.vue'

const route  = useRoute()
const bank   = ref(null)
const loading = ref(true)
const error   = ref(null)

const FLAGS = { USD: '🇺🇸', EUR: '🇪🇺', GBP: '🇬🇧', CHF: '🇨🇭', PLN: '🇵🇱' }

const currencyFlag  = (code) => FLAGS[code] ?? '💱'
const formatRate    = (v)    => Number(v).toFixed(2)
const formatDate    = (iso)  => iso ? new Date(iso).toLocaleString('uk-UA', { hour: '2-digit', minute: '2-digit', day: '2-digit', month: '2-digit' }) : ''

onMounted(async () => {
  try {
    const res = await banksApi.detail(route.params.slug)
    bank.value = unwrapData(res)
  } catch (e) {
    error.value = e.message
  } finally {
    loading.value = false
  }
})
</script>

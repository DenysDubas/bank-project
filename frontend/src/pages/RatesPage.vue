<template>
  <div>
    <PageHeader
      title="Курси валют"
      subtitle="Актуальні курси обміну валют у банках України"
    />

    <!-- NBU + Average strip -->
    <div v-if="(nbuRates?.length ?? 0) > 0" class="grid grid-cols-2 sm:grid-cols-5 gap-3 mb-6">
      <div
        v-for="item in nbuRates"
        :key="item.currency_code"
        class="card p-3 text-center"
      >
        <p class="text-xs text-gray-400 mb-0.5">{{ FLAGS[item.currency_code] }} {{ item.currency_code }}</p>
        <p class="text-base font-bold text-gray-900">{{ item.nbu_rate?.toFixed(2) ?? '—' }}</p>
        <p class="text-xs text-gray-400 mt-1">НБУ</p>
        <div class="mt-2 pt-2 border-t border-gray-100 flex justify-between text-xs">
          <span class="text-green-600">{{ item.avg_buy?.toFixed(2) ?? '—' }}</span>
          <span class="text-gray-300">|</span>
          <span class="text-red-500">{{ item.avg_sell?.toFixed(2) ?? '—' }}</span>
        </div>
        <p class="text-[10px] text-gray-300 mt-0.5">сер. купівля/продаж</p>
      </div>
    </div>

    <!-- Filters -->
    <div class="card p-4 mb-6 flex flex-col sm:flex-row gap-4">
      <!-- Currency filter -->
      <div class="flex-1">
        <label class="block text-xs font-medium text-gray-600 mb-1.5">Валюти</label>
        <div class="flex flex-wrap gap-2">
          <button
            v-for="cur in CURRENCIES"
            :key="cur"
            @click="toggleCurrency(cur)"
            class="btn text-xs px-3 py-1"
            :class="selectedCurrencies.includes(cur) ? 'btn-primary' : 'btn-secondary'"
          >
            {{ FLAGS[cur] }} {{ cur }}
          </button>
        </div>
      </div>

      <!-- Bank filter -->
      <div class="sm:w-56">
        <label class="block text-xs font-medium text-gray-600 mb-1.5">Банк</label>
        <select
          v-model="selectedBankSlug"
          @change="applyFilters"
          class="select"
        >
          <option value="">Всі банки</option>
          <option v-for="bank in banks" :key="bank.slug" :value="bank.slug">
            {{ bank.name }}
          </option>
        </select>
      </div>

      <div class="flex items-end">
        <button @click="resetFilters" class="btn-secondary text-xs">Скинути</button>
      </div>
    </div>

    <LoadingSpinner v-if="loading" />
    <ErrorAlert v-else-if="error" :message="error" />

    <!-- Rates tables per currency -->
    <div v-else class="space-y-6">
      <div
        v-for="(currencyRates, code) in ratesByCurrency"
        :key="code"
        class="card overflow-hidden"
      >
        <div class="px-6 py-4 bg-gray-50 border-b border-gray-100 flex items-center gap-3">
          <span class="text-2xl">{{ FLAGS[code] }}</span>
          <div>
            <h2 class="font-semibold text-gray-900">{{ code }}</h2>
            <p class="text-xs text-gray-400">{{ CURRENCY_NAMES[code] }}</p>
          </div>
          <div class="ml-auto text-right">
            <p class="text-xs text-gray-400">НБУ</p>
            <p class="text-sm font-bold text-gray-700">{{ getNbuRate(code) }}</p>
          </div>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-sm">
            <thead class="text-gray-400 text-xs uppercase tracking-wide">
              <tr>
                <th class="px-6 py-2 text-left">Банк</th>
                <th class="px-6 py-2 text-right">Купівля</th>
                <th class="px-6 py-2 text-right">Продаж</th>
                <th class="px-6 py-2 text-right">Спред</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
              <tr
                v-for="rate in currencyRates"
                :key="rate.id"
                class="hover:bg-blue-50 transition-colors"
              >
                <td class="px-6 py-3">
                  <RouterLink
                    v-if="rate.bank"
                    :to="`/banks/${rate.bank.slug}`"
                    class="flex items-center gap-2 hover:text-primary-700"
                  >
                    <img
                      v-if="rate.bank.logo"
                      :src="rate.bank.logo"
                      :alt="rate.bank.name"
                      class="w-6 h-6 rounded object-contain"
                    />
                    <span class="font-medium text-gray-800">{{ rate.bank.name }}</span>
                  </RouterLink>
                </td>
                <td class="px-6 py-3 text-right">
                  <span class="font-semibold text-green-600">{{ rate.buy ? rate.buy.toFixed(2) : '—' }}</span>
                </td>
                <td class="px-6 py-3 text-right">
                  <span class="font-semibold text-red-500">{{ rate.sell ? rate.sell.toFixed(2) : '—' }}</span>
                </td>
                <td class="px-6 py-3 text-right text-gray-400 text-xs">
                  {{ spread(rate) }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <p v-if="!Object.keys(ratesByCurrency).length" class="text-center text-gray-400 py-12">
        Курси не знайдено. Спробуйте змінити фільтри.
      </p>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, watch } from 'vue'
import { RouterLink } from 'vue-router'
import { useRatesStore }  from '@/stores/rates'
import { useBanksStore }  from '@/stores/banks'
import { storeToRefs }    from 'pinia'
import PageHeader    from '@/components/ui/PageHeader.vue'
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue'
import ErrorAlert    from '@/components/ui/ErrorAlert.vue'

const CURRENCIES    = ['USD', 'EUR', 'GBP', 'CHF', 'PLN']
const FLAGS         = { USD: '🇺🇸', EUR: '🇪🇺', GBP: '🇬🇧', CHF: '🇨🇭', PLN: '🇵🇱' }
const CURRENCY_NAMES = { USD: 'Долар США', EUR: 'Євро', GBP: 'Фунт стерлінгів', CHF: 'Швейцарський франк', PLN: 'Польський злотий' }

const ratesStore = useRatesStore()
const banksStore = useBanksStore()

const { loading, error, ratesByCurrency, nbuRates, selectedCurrencies } = storeToRefs(ratesStore)
const { banks } = storeToRefs(banksStore)

const selectedBankSlug = ref('')

function toggleCurrency(cur) {
  const idx = selectedCurrencies.value.indexOf(cur)
  if (idx === -1) {
    selectedCurrencies.value.push(cur)
  } else {
    selectedCurrencies.value.splice(idx, 1)
  }
  ratesStore.fetchRates()
}

function applyFilters() {
  ratesStore.setFilters({
    banks: selectedBankSlug.value ? [selectedBankSlug.value] : [],
  })
  ratesStore.fetchRates()
}

function resetFilters() {
  selectedBankSlug.value = ''
  ratesStore.setFilters({ banks: [], currencies: [] })
  ratesStore.fetchRates()
}

function getNbuRate(code) {
  const r = nbuRates.value.find(n => n.currency_code === code)
  return r?.nbu_rate ? r.nbu_rate.toFixed(4) : '—'
}

function spread(rate) {
  if (!rate.buy || !rate.sell) return '—'
  return (rate.sell - rate.buy).toFixed(2)
}

onMounted(() => {
  ratesStore.fetchRates()
  ratesStore.fetchNbuRates()
  banksStore.fetchBanks()
})
</script>

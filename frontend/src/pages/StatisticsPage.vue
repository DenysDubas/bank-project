<template>
  <div>
    <PageHeader
      title="Статистика курсів"
      subtitle="Динаміка зміни курсів валют за обраний період"
    />

    <!-- Controls -->
    <div class="card p-4 mb-6 flex flex-col sm:flex-row gap-4 items-end">
      <div>
        <label class="block text-xs font-medium text-gray-600 mb-1.5">Валюта</label>
        <select v-model="form.currency" class="select w-36">
          <option v-for="c in CURRENCIES" :key="c" :value="c">{{ FLAGS[c] }} {{ c }}</option>
        </select>
      </div>
      <div>
        <label class="block text-xs font-medium text-gray-600 mb-1.5">Від</label>
        <input v-model="form.from" type="date" :max="form.to" class="input w-40" />
      </div>
      <div>
        <label class="block text-xs font-medium text-gray-600 mb-1.5">До</label>
        <input v-model="form.to" type="date" :max="today" class="input w-40" />
      </div>
      <button @click="loadHistory" class="btn-primary" :disabled="loading">
        <svg v-if="loading" class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24">
          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
          <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
        </svg>
        Показати
      </button>
    </div>

    <ErrorAlert v-if="error" :message="error" class="mb-6" />

    <div
      v-if="historyMeta?.note_uk"
      class="mb-6 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900"
    >
      {{ historyMeta.note_uk }}
      <span v-if="historyMeta.calendar_days_with_data != null" class="block mt-1 text-xs text-amber-800/90">
        Зараз у відповіді: {{ historyMeta.calendar_days_with_data }} календарних дні з даними за вибраним діапазоном.
      </span>
    </div>

    <!-- Summary cards -->
    <div v-if="history.length" class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-6">
      <div class="card p-4">
        <p class="text-xs text-gray-400">Мін. купівля</p>
        <p class="text-xl font-bold text-green-600 mt-1">{{ stats.minBuy }}</p>
      </div>
      <div class="card p-4">
        <p class="text-xs text-gray-400">Макс. купівля</p>
        <p class="text-xl font-bold text-green-700 mt-1">{{ stats.maxBuy }}</p>
      </div>
      <div class="card p-4">
        <p class="text-xs text-gray-400">Мін. продаж</p>
        <p class="text-xl font-bold text-red-400 mt-1">{{ stats.minSell }}</p>
      </div>
      <div class="card p-4">
        <p class="text-xs text-gray-400">Макс. продаж</p>
        <p class="text-xl font-bold text-red-600 mt-1">{{ stats.maxSell }}</p>
      </div>
    </div>

    <!-- Chart -->
    <div v-if="history.length" class="card p-6 mb-6">
      <h2 class="text-base font-semibold text-gray-800 mb-4">
        {{ FLAGS[form.currency] }} {{ form.currency }} — середній курс по банках
      </h2>
      <Line :data="chartData" :options="chartOptions" class="max-h-72" />
    </div>

    <!-- Data table -->
    <div v-if="history.length" class="card overflow-hidden">
      <div class="px-6 py-4 border-b border-gray-100">
        <h2 class="text-base font-semibold text-gray-800">Дані по днях</h2>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full text-sm">
          <thead class="bg-gray-50 text-xs text-gray-400 uppercase tracking-wide">
            <tr>
              <th class="px-6 py-3 text-left">Дата</th>
              <th class="px-6 py-3 text-right">Сер. купівля</th>
              <th class="px-6 py-3 text-right">Сер. продаж</th>
              <th class="px-6 py-3 text-right hidden sm:table-cell">Мін. купівля</th>
              <th class="px-6 py-3 text-right hidden sm:table-cell">Макс. продаж</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-50">
            <tr v-for="row in history" :key="row.date" class="hover:bg-gray-50">
              <td class="px-6 py-3 font-medium text-gray-700">{{ formatDate(row.date) }}</td>
              <td class="px-6 py-3 text-right text-green-600">{{ row.avg_buy?.toFixed(2) ?? '—' }}</td>
              <td class="px-6 py-3 text-right text-red-500">{{ row.avg_sell?.toFixed(2) ?? '—' }}</td>
              <td class="px-6 py-3 text-right text-gray-400 hidden sm:table-cell">{{ row.min_buy?.toFixed(2) ?? '—' }}</td>
              <td class="px-6 py-3 text-right text-gray-400 hidden sm:table-cell">{{ row.max_sell?.toFixed(2) ?? '—' }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <div v-else-if="!loading && searched" class="text-center text-gray-400 py-12">
      Немає даних за обраний період. Можливо, оновлення ще не відбулося.
    </div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue'
import { Line } from 'vue-chartjs'
import {
  Chart as ChartJS,
  CategoryScale, LinearScale, PointElement, LineElement,
  Title, Tooltip, Legend, Filler,
} from 'chart.js'
import { ratesApi }   from '@/services/api'
import PageHeader    from '@/components/ui/PageHeader.vue'
import ErrorAlert    from '@/components/ui/ErrorAlert.vue'

ChartJS.register(CategoryScale, LinearScale, PointElement, LineElement, Title, Tooltip, Legend, Filler)

const CURRENCIES = ['USD', 'EUR', 'GBP', 'CHF', 'PLN']
const FLAGS      = { USD: '🇺🇸', EUR: '🇪🇺', GBP: '🇬🇧', CHF: '🇨🇭', PLN: '🇵🇱' }

const today    = new Date().toISOString().slice(0, 10)
const thirtyDaysAgo = new Date(Date.now() - 30 * 86400000).toISOString().slice(0, 10)

const form = ref({ currency: 'USD', from: thirtyDaysAgo, to: today })

const history     = ref([])
const historyMeta = ref(null)
const loading     = ref(false)
const error       = ref(null)
const searched    = ref(false)

const formatDate = (d) => new Date(d).toLocaleDateString('uk-UA', { day: '2-digit', month: '2-digit' })

const stats = computed(() => {
  if (!history.value.length) return {}
  const buys  = history.value.map(r => r.avg_buy).filter(Boolean)
  const sells = history.value.map(r => r.avg_sell).filter(Boolean)
  return {
    minBuy:  Math.min(...buys).toFixed(2),
    maxBuy:  Math.max(...buys).toFixed(2),
    minSell: Math.min(...sells).toFixed(2),
    maxSell: Math.max(...sells).toFixed(2),
  }
})

const chartData = computed(() => ({
  labels: history.value.map(r => formatDate(r.date)),
  datasets: [
    {
      label:           'Середня купівля',
      data:            history.value.map(r => r.avg_buy),
      borderColor:     '#16a34a',
      backgroundColor: 'rgba(22,163,74,0.08)',
      fill:            true,
      tension:         0.4,
      pointRadius:     3,
    },
    {
      label:           'Середній продаж',
      data:            history.value.map(r => r.avg_sell),
      borderColor:     '#ef4444',
      backgroundColor: 'rgba(239,68,68,0.08)',
      fill:            true,
      tension:         0.4,
      pointRadius:     3,
    },
  ],
}))

const chartOptions = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: {
    legend: { position: 'top' },
    tooltip: { mode: 'index', intersect: false },
  },
  scales: {
    y: { grid: { color: '#f3f4f6' } },
    x: { grid: { display: false } },
  },
}

async function loadHistory() {
  loading.value  = true
  error.value    = null
  searched.value = true
  try {
    const res         = await ratesApi.history({ currency: form.value.currency, from: form.value.from, to: form.value.to })
    historyMeta.value = res.meta ?? null
    history.value     = Array.isArray(res.data) ? res.data : []
  } catch (e) {
    error.value = e.message
  } finally {
    loading.value = false
  }
}
</script>

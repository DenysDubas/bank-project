<template>
  <div>
    <PageHeader
      title="Відділення банків"
      subtitle="Знайдіть найближчі відділення на основі вашого місцезнаходження"
    />

    <!-- Controls -->
    <div class="card p-4 mb-6 flex flex-col sm:flex-row gap-4 items-end">
      <div class="sm:w-52">
        <label class="block text-xs font-medium text-gray-600 mb-1.5">Банк</label>
        <select v-model="selectedBank" class="select">
          <option value="">Всі банки</option>
          <option v-for="bank in banks" :key="bank.slug" :value="bank.slug">
            {{ bank.name }}
          </option>
        </select>
      </div>
      <div>
        <label class="block text-xs font-medium text-gray-600 mb-1.5">Радіус (км)</label>
        <select v-model.number="radius" class="select w-28">
          <option v-for="r in [1, 2, 5, 10, 20]" :key="r" :value="r">{{ r }} км</option>
        </select>
      </div>
      <button @click="search" class="btn-primary" :disabled="loading">
        <svg v-if="loading" class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24">
          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
          <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
        </svg>
        <span>📍 Знайти поруч</span>
      </button>
    </div>

    <ErrorAlert v-if="locationError" :message="locationError" class="mb-6" />
    <ErrorAlert v-if="error" :message="error" class="mb-6" />

    <div class="grid lg:grid-cols-5 gap-6">
      <!-- Map -->
      <div class="lg:col-span-3">
        <div ref="mapEl" class="h-96 lg:h-[520px] min-h-[384px] rounded-xl shadow-sm border border-gray-100 z-0 bg-gray-100" />
      </div>

      <!-- List -->
      <div class="lg:col-span-2 space-y-3 max-h-[520px] overflow-y-auto px-1">
        <div
          v-for="branch in branches"
          :key="branch.id"
          class="card p-4 cursor-pointer hover:shadow-md transition-shadow"
          :class="selected?.id === branch.id ? 'ring-2 ring-primary-500' : ''"
          @click="selectBranch(branch)"
        >
          <div class="flex items-start gap-3">
            <img
              v-if="branch.bank?.logo"
              :src="branch.bank.logo"
              :alt="branch.bank.name"
              class="w-8 h-8 rounded object-contain shrink-0"
            />
            <div class="flex-1 min-w-0">
              <p class="text-sm font-semibold text-gray-900 truncate">{{ branch.name }}</p>
              <p class="text-xs text-gray-500 mt-0.5">{{ branch.address }}</p>
              <p v-if="branch.phone" class="text-xs text-gray-400">{{ branch.phone }}</p>
            </div>
            <span v-if="branch.distance_km != null" class="text-xs font-medium text-primary-600 whitespace-nowrap ml-2">
              {{ branch.distance_km }} км
            </span>
          </div>
        </div>

        <p v-if="!branches.length && hasSearched && !loading" class="text-center text-gray-400 text-sm py-8">
          Відділення не знайдено в обраному радіусі
        </p>
        <p v-if="!hasSearched && !loading" class="text-center text-gray-400 text-sm py-8">
          Натисніть «Знайти поруч» і дозвольте геолокацію
        </p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted, watch, nextTick } from 'vue'
import { useBranchesStore } from '@/stores/branches'
import { useBanksStore }    from '@/stores/banks'
import { storeToRefs }      from 'pinia'
import PageHeader           from '@/components/ui/PageHeader.vue'
import ErrorAlert           from '@/components/ui/ErrorAlert.vue'

const branchesStore = useBranchesStore()
const banksStore    = useBanksStore()

const { branches, loading, error, locationError } = storeToRefs(branchesStore)
const { banks } = storeToRefs(banksStore)

const selectedBank = ref('')
const radius       = ref(5)
const selected     = ref(null)
const mapEl        = ref(null)
const hasSearched  = ref(false)

let leafletMap = null
let markers    = []
let userLayers = []

async function search() {
  hasSearched.value = true
  await branchesStore.locateAndFetch({
    radius: radius.value,
    bank: selectedBank.value || undefined,
  })
  await nextTick()
  leafletMap?.invalidateSize()
}

function selectBranch(branch) {
  selected.value = branch
  const marker = markers.find(m => m.branchId === branch.id)
  if (marker) {
    leafletMap.setView([branch.latitude, branch.longitude], 16)
    marker.openPopup()
  }
}

async function initMap() {
  if (!mapEl.value) return

  const L = (await import('leaflet')).default

  // Fix default icons with Vite
  delete L.Icon.Default.prototype._getIconUrl
  L.Icon.Default.mergeOptions({
    iconRetinaUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/images/marker-icon-2x.png',
    iconUrl:       'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/images/marker-icon.png',
    shadowUrl:     'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/images/marker-shadow.png',
  })

  leafletMap = L.map(mapEl.value).setView([50.45, 30.52], 12)

  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© <a href="https://openstreetmap.org">OpenStreetMap</a>',
    maxZoom: 19,
  }).addTo(leafletMap)

  await nextTick()
  leafletMap.invalidateSize()
}

function updateMapMarkers() {
  if (!leafletMap) return

  import('leaflet').then(({ default: L }) => {
    markers.forEach(m => m.remove())
    markers = []
    userLayers.forEach(l => l.remove())
    userLayers = []

    if (branchesStore.userLocation) {
      userLayers.push(L.circle(
        [branchesStore.userLocation.lat, branchesStore.userLocation.lng],
        { radius: radius.value * 1000, color: '#3b82f6', fillOpacity: 0.05, weight: 1 }
      ).addTo(leafletMap))

      userLayers.push(L.circleMarker(
        [branchesStore.userLocation.lat, branchesStore.userLocation.lng],
        { radius: 8, color: '#3b82f6', fillColor: '#3b82f6', fillOpacity: 0.9 }
      ).bindPopup('Ваше місцезнаходження').addTo(leafletMap))
    }

    branches.value.forEach(branch => {
      const marker = L.marker([branch.latitude, branch.longitude])
        .bindPopup(`
          <strong>${branch.name}</strong><br>
          ${branch.address}<br>
          ${branch.phone ? `📞 ${branch.phone}` : ''}
          ${branch.distance_km != null ? `<br><em>${branch.distance_km} км від вас</em>` : ''}
        `)
        .addTo(leafletMap)

      marker.branchId = branch.id
      marker.on('click', () => { selected.value = branch })
      markers.push(marker)
    })

    if (branches.value.length) {
      const group = L.featureGroup(markers)
      leafletMap.fitBounds(group.getBounds().pad(0.1))
    } else if (branchesStore.userLocation) {
      leafletMap.setView(
        [branchesStore.userLocation.lat, branchesStore.userLocation.lng],
        13
      )
    }

    nextTick(() => leafletMap.invalidateSize())
  })
}

watch(branches, updateMapMarkers)

onMounted(() => {
  banksStore.fetchBanks()
  initMap()
})

onUnmounted(() => {
  if (leafletMap) {
    leafletMap.remove()
    leafletMap = null
  }
})
</script>

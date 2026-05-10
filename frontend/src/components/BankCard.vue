<template>
  <RouterLink :to="`/banks/${bank.slug}`" class="card p-5 hover:shadow-md transition-shadow flex flex-col gap-3 group">
    <div class="flex items-center gap-3">
      <img
        v-if="bank.logo"
        :src="bank.logo"
        :alt="bank.name"
        class="w-12 h-12 rounded-lg object-contain border border-gray-100 bg-white p-1"
        @error="logoError = true"
      />
      <div v-else class="w-12 h-12 rounded-lg bg-primary-100 flex items-center justify-center text-primary-600 font-bold text-lg">
        {{ bank.name[0] }}
      </div>
      <div class="flex-1 min-w-0">
        <h3 class="font-semibold text-gray-900 group-hover:text-primary-700 truncate">{{ bank.name }}</h3>
        <StarRating :rating="bank.rating" :showValue="true" />
      </div>
    </div>

    <div class="space-y-1 text-sm text-gray-500">
      <p v-if="bank.phone" class="flex items-center gap-1.5">
        <span>📞</span> {{ bank.phone }}
      </p>
      <p v-if="bank.email" class="flex items-center gap-1.5 truncate">
        <span>✉️</span> {{ bank.email }}
      </p>
    </div>

    <div class="mt-auto pt-2 flex items-center justify-between">
      <a
        v-if="bank.website"
        :href="bank.website"
        target="_blank"
        rel="noopener"
        class="text-xs text-primary-600 hover:underline"
        @click.stop
      >
        {{ bank.website.replace(/^https?:\/\//, '') }}
      </a>
      <span class="text-xs text-gray-400 group-hover:text-primary-500 ml-auto">Детальніше →</span>
    </div>
  </RouterLink>
</template>

<script setup>
import { ref } from 'vue'
import { RouterLink } from 'vue-router'
import StarRating from '@/components/ui/StarRating.vue'

defineProps({ bank: { type: Object, required: true } })

const logoError = ref(false)
</script>

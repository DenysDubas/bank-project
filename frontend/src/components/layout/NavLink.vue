<template>
  <RouterLink
    :to="to"
    class="px-3 py-2 rounded-lg text-sm font-medium transition-colors"
    :class="isActive
      ? 'bg-primary-50 text-primary-700'
      : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900'"
  >
    <slot />
  </RouterLink>
</template>

<script setup>
import { computed } from 'vue'
import { RouterLink, useLink } from 'vue-router'

const props = defineProps({ to: { type: String, required: true } })

const { isActive } = useLink({ to: computed(() => props.to) })
</script>

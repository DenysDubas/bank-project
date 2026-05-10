<template>
  <div class="mb-6">
    <h1 class="text-2xl font-bold text-gray-900">{{ title }}</h1>
    <p v-if="subtitle" class="mt-1 text-sm text-gray-500">{{ subtitle }}</p>
  </div>
</template>

<script setup>
defineProps({
  title:    { type: String, required: true },
  subtitle: String,
})
</script>

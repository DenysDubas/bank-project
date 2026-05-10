<template>
  <div class="min-h-screen flex items-center justify-center bg-gray-50">
    <div class="text-center">
      <p class="text-8xl font-bold text-primary-200">404</p>
      <h1 class="mt-4 text-2xl font-semibold text-gray-900">Сторінку не знайдено</h1>
      <p class="mt-2 text-gray-500">Запитувана сторінка не існує.</p>
      <RouterLink to="/" class="btn-primary mt-6 inline-flex">← На головну</RouterLink>
    </div>
  </div>
</template>

<script setup>
import { RouterLink } from 'vue-router'
</script>

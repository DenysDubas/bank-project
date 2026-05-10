<template>
  <header class="bg-white border-b border-gray-200 sticky top-0 z-30">
    <nav class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
      <div class="flex h-16 items-center justify-between">
        <!-- Logo -->
        <RouterLink to="/" class="flex items-center gap-2 font-bold text-primary-700 text-lg select-none">
          <span class="text-2xl">🏦</span>
          <span>УкрКурс</span>
        </RouterLink>

        <!-- Desktop nav -->
        <div class="hidden sm:flex items-center gap-1">
          <NavLink v-for="link in links" :key="link.to" :to="link.to">
            {{ link.label }}
          </NavLink>
        </div>

        <!-- Mobile burger -->
        <button
          class="sm:hidden p-2 rounded-lg text-gray-500 hover:bg-gray-100"
          @click="mobileOpen = !mobileOpen"
          aria-label="Меню"
        >
          <svg v-if="!mobileOpen" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
          </svg>
          <svg v-else class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
          </svg>
        </button>
      </div>

      <!-- Mobile menu -->
      <Transition name="slide">
        <div v-if="mobileOpen" class="sm:hidden pb-3 space-y-1">
          <RouterLink
            v-for="link in links"
            :key="link.to"
            :to="link.to"
            class="block px-3 py-2 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-100"
            active-class="bg-primary-50 text-primary-700"
            @click="mobileOpen = false"
          >
            {{ link.label }}
          </RouterLink>
        </div>
      </Transition>
    </nav>
  </header>
</template>

<script setup>
import { ref } from 'vue'
import { RouterLink } from 'vue-router'
import NavLink from './NavLink.vue'

const mobileOpen = ref(false)

const links = [
  { to: '/rates',      label: 'Курси валют' },
  { to: '/statistics', label: 'Статистика' },
  { to: '/banks',      label: 'Банки' },
  { to: '/branches',   label: 'Відділення' },
]
</script>

<style scoped>
.slide-enter-active,
.slide-leave-active {
  transition: all 0.2s ease;
}
.slide-enter-from,
.slide-leave-to {
  opacity: 0;
  transform: translateY(-8px);
}
</style>

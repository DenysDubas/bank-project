<template>
  <div>
    <PageHeader title="Банки" subtitle="Список банків-учасників з актуальними даними" />

    <LoadingSpinner v-if="loading" />
    <ErrorAlert v-else-if="error" :message="error" />

    <div v-else class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
      <BankCard v-for="bank in banks" :key="bank.id" :bank="bank" />
    </div>
  </div>
</template>

<script setup>
import { onMounted } from 'vue'
import { useBanksStore } from '@/stores/banks'
import { storeToRefs } from 'pinia'
import PageHeader    from '@/components/ui/PageHeader.vue'
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue'
import ErrorAlert    from '@/components/ui/ErrorAlert.vue'
import BankCard      from '@/components/BankCard.vue'

const store = useBanksStore()
const { banks, loading, error } = storeToRefs(store)

onMounted(() => store.fetchBanks())
</script>

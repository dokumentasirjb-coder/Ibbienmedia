<script setup>
import { Inbox } from 'lucide-vue-next'

defineProps({
  title: {
    type: String,
    default: 'Tidak ada data',
  },
  description: {
    type: String,
    default: 'Belum ada data yang sesuai untuk ditampilkan saat ini.',
  },
})
</script>

<template>
  <div class="flex flex-col items-center justify-center rounded-2xl border-2 border-dashed border-slate-900 bg-white px-6 py-14 text-center shadow-[4px_4px_0_#111827]">
    <div class="mb-4 flex h-12 w-12 items-center justify-center rounded-xl border-2 border-slate-900 bg-[#FDCB35] text-slate-900 shadow-[2px_2px_0_#111827]">
      <Inbox class="h-6 w-6" />
    </div>
    <h3 class="text-base font-extrabold text-slate-900">{{ title }}</h3>
    <p class="mt-1 max-w-sm text-sm font-medium text-slate-600">{{ description }}</p>
    <div v-if="$slots.default" class="mt-5">
      <slot />
    </div>
  </div>
</template>

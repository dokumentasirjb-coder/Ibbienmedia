<script setup>
import { useToastStore } from '@/stores/toast'
import { CheckCircle2, AlertCircle, Info, X } from 'lucide-vue-next'

const toastStore = useToastStore()

function styles(type) {
  if (type === 'success') {
    return 'bg-emerald-300 text-slate-900'
  }
  if (type === 'error') {
    return 'bg-[#F95738] text-white'
  }
  return 'bg-[#FDCB35] text-slate-900'
}
</script>

<template>
  <div class="pointer-events-none fixed bottom-5 right-5 z-50 flex flex-col gap-2.5 max-w-sm w-full px-4 sm:px-0">
    <TransitionGroup name="slide-up">
      <div
        v-for="toast in toastStore.toasts"
        :key="toast.id"
        class="pointer-events-auto flex items-start gap-3 rounded-xl border-2 border-slate-900 px-4 py-3 shadow-[4px_4px_0_#111827]"
        :class="styles(toast.type)"
      >
        <CheckCircle2 v-if="toast.type === 'success'" class="h-5 w-5 shrink-0 mt-0.5" />
        <AlertCircle v-else-if="toast.type === 'error'" class="h-5 w-5 shrink-0 mt-0.5" />
        <Info v-else class="h-5 w-5 shrink-0 mt-0.5" />
        <p class="flex-1 text-sm font-bold leading-snug">{{ toast.message }}</p>
        <button
          type="button"
          class="shrink-0 opacity-80 hover:opacity-100 transition"
          @click="toastStore.remove(toast.id)"
        >
          <X class="h-4 w-4" />
        </button>
      </div>
    </TransitionGroup>
  </div>
</template>

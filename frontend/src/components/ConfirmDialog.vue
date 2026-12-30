<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { AlertTriangle, HelpCircle, X } from 'lucide-vue-next'
import { useDialogStore } from '@/stores/dialog'

const dialog = useDialogStore()
const textareaRef = ref(null)

const headerBg = computed(() => {
  if (dialog.state.variant === 'warning') return 'bg-[#FDCB35] text-slate-900'
  if (dialog.state.variant === 'primary') return 'bg-sky-400 text-slate-900'
  return 'bg-[#F95738] text-white'
})

const iconTileClasses = computed(() => {
  if (dialog.state.variant === 'warning') return 'bg-[#FDCB35] text-slate-900'
  if (dialog.state.variant === 'primary') return 'bg-sky-300 text-slate-900'
  return 'bg-rose-400 text-white'
})

const confirmButtonClasses = computed(() => {
  if (dialog.state.variant === 'warning') return 'bg-[#FDCB35] text-slate-900'
  if (dialog.state.variant === 'primary') return 'bg-sky-400 text-slate-900'
  return 'bg-[#F95738] text-white hover:bg-[#E54628]'
})

watch(
  () => dialog.state.open,
  async (isOpen) => {
    if (isOpen && dialog.state.mode === 'prompt') {
      await nextTick()
      textareaRef.value?.focus()
    }
  },
)

function onKeydown(event) {
  if (event.key === 'Escape' && dialog.state.open) {
    dialog.cancel()
  }
}

onMounted(() => window.addEventListener('keydown', onKeydown))
onBeforeUnmount(() => window.removeEventListener('keydown', onKeydown))
</script>

<template>
  <Transition name="fade">
    <div
      v-if="dialog.state.open"
      class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/55 p-4 backdrop-blur-[1px]"
      @click.self="dialog.cancel()"
    >
      <div role="alertdialog" aria-modal="true" class="w-full max-w-md retro-window">
        <!-- Window Top Bar -->
        <div class="flex items-center justify-between border-b-2 border-slate-900 px-4 py-2.5" :class="headerBg">
          <div class="flex items-center gap-1.5">
            <span class="h-2.5 w-2.5 rounded-full border-2 border-slate-900 bg-white" />
            <span class="h-2.5 w-2.5 rounded-full border-2 border-slate-900 bg-[#FDCB35]" />
            <span class="h-2.5 w-2.5 rounded-full border-2 border-slate-900 bg-emerald-400" />
          </div>
          <span class="font-mono text-[11px] font-extrabold tracking-widest uppercase">KONFIRMASI</span>
          <button
            type="button"
            class="rounded-md border-2 border-slate-900 bg-white p-0.5 text-slate-900 hover:bg-[#FDCB35] transition"
            aria-label="Tutup"
            @click="dialog.cancel()"
          >
            <X class="h-3.5 w-3.5" />
          </button>
        </div>

        <div class="p-6 bg-white">
          <div class="flex items-start gap-4">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border-2 border-slate-900 shadow-[2px_2px_0_#111827]" :class="iconTileClasses">
              <HelpCircle v-if="dialog.state.variant === 'primary'" class="h-6 w-6" />
              <AlertTriangle v-else class="h-6 w-6" />
            </div>

            <div class="min-w-0 flex-1">
              <h3 class="text-lg font-extrabold text-slate-900 leading-snug">
                {{ dialog.state.title }}
              </h3>
              <p class="mt-1.5 text-sm font-medium leading-relaxed text-slate-600">
                {{ dialog.state.message }}
              </p>
            </div>
          </div>

          <div v-if="dialog.state.mode === 'prompt'" class="mt-5">
            <textarea
              ref="textareaRef"
              v-model="dialog.state.inputValue"
              rows="3"
              :placeholder="dialog.state.placeholder"
              class="w-full retro-input px-3.5 py-2.5 text-sm font-medium"
              @input="dialog.state.validationError = ''"
            />
            <p v-if="dialog.state.validationError" class="mt-1.5 text-xs font-extrabold text-[#F95738]">
              {{ dialog.state.validationError }}
            </p>
          </div>
        </div>

        <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5 border-t-2 border-slate-900 bg-[#F9F6EE] px-6 py-4">
          <button type="button" class="w-full sm:w-auto retro-btn bg-white px-4 py-2 text-sm text-slate-900" @click="dialog.cancel()">
            {{ dialog.state.cancelText }}
          </button>
          <button type="button" class="w-full sm:w-auto retro-btn px-5 py-2 text-sm" :class="confirmButtonClasses" @click="dialog.submit()">
            {{ dialog.state.confirmText }}
          </button>
        </div>
      </div>
    </div>
  </Transition>
</template>

import { defineStore } from 'pinia'
import { reactive } from 'vue'

export const useDialogStore = defineStore('dialog', () => {
  let resolver = null

  const state = reactive({
    open: false,
    mode: 'confirm', // 'confirm' | 'prompt'
    title: '',
    message: '',
    placeholder: '',
    confirmText: 'Ya, Lanjutkan',
    cancelText: 'Batal',
    variant: 'danger', // 'danger' | 'warning' | 'primary'
    required: true,
    inputValue: '',
    validationError: '',
  })

  function openDialog(options) {
    if (resolver) {
      resolver(state.mode === 'prompt' ? null : false)
      resolver = null
    }

    state.open = true
    state.mode = options.mode || 'confirm'
    state.title = options.title || 'Konfirmasi'
    state.message = options.message || ''
    state.placeholder = options.placeholder || ''
    state.confirmText = options.confirmText || 'Ya, Lanjutkan'
    state.cancelText = options.cancelText || 'Batal'
    state.variant = options.variant || 'danger'
    state.required = options.required !== false
    state.inputValue = options.defaultValue || ''
    state.validationError = ''

    return new Promise((resolve) => {
      resolver = resolve
    })
  }

  function confirm(options = {}) {
    return openDialog({ ...options, mode: 'confirm' })
  }

  function prompt(options = {}) {
    return openDialog({
      confirmText: 'Kirim',
      ...options,
      mode: 'prompt',
    })
  }

  function submit() {
    if (state.mode === 'prompt') {
      const trimmed = state.inputValue.trim()
      if (state.required && !trimmed) {
        state.validationError = 'Bidang ini wajib diisi.'
        return
      }
      const done = resolver
      resolver = null
      state.open = false
      if (done) done(trimmed)
      return
    }

    const done = resolver
    resolver = null
    state.open = false
    if (done) done(true)
  }

  function cancel() {
    const done = resolver
    const mode = state.mode
    resolver = null
    state.open = false
    state.validationError = ''
    if (done) done(mode === 'prompt' ? null : false)
  }

  return {
    state,
    confirm,
    prompt,
    submit,
    cancel,
  }
})

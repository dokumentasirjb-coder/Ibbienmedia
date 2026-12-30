<script setup>
import { onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { Loader2 } from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'
import { useToastStore } from '@/stores/toast'

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()
const toast = useToastStore()

onMounted(async () => {
  const token = route.query.token
  if (!token || typeof token !== 'string') {
    router.replace({ name: 'login', query: { error: 'google_failed' } })
    return
  }

  try {
    const user = await authStore.loginWithToken(token)
    toast.success(`Selamat datang, ${user.name}!`)
    router.replace(user.role === 'admin' ? { name: 'admin-dashboard' } : { name: 'catalog' })
  } catch {
    router.replace({ name: 'login', query: { error: 'google_failed' } })
  }
})
</script>

<template>
  <div class="min-h-screen flex items-center justify-center retro-canvas px-4">
    <div class="w-full max-w-sm retro-window">
      <div class="flex items-center justify-between border-b-2 border-slate-900 bg-[#F95738] px-4 py-2.5">
        <div class="flex items-center gap-1.5">
          <span class="h-3 w-3 rounded-full border-2 border-slate-900 bg-white" />
          <span class="h-3 w-3 rounded-full border-2 border-slate-900 bg-[#FDCB35]" />
          <span class="h-3 w-3 rounded-full border-2 border-slate-900 bg-emerald-400" />
        </div>
        <span class="font-mono text-[11px] font-extrabold tracking-widest text-white uppercase">AUTH • GOOGLE</span>
        <span class="w-10" />
      </div>
      <div class="flex flex-col items-center p-8 bg-white text-center">
        <div class="flex h-14 w-14 items-center justify-center rounded-2xl border-2 border-slate-900 bg-[#FDCB35] shadow-[3px_3px_0_#111827]">
          <Loader2 class="h-7 w-7 animate-spin text-slate-900" />
        </div>
        <p class="mt-4 text-sm font-extrabold text-slate-900">Menyelesaikan Login Google...</p>
        <p class="mt-1 text-xs font-medium text-slate-500">Mohon tunggu sebentar.</p>
      </div>
    </div>
  </div>
</template>

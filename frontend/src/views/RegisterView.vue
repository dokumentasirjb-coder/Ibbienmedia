<script setup>
import { reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { Clapperboard, AlertCircle, UserPlus } from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'
import { useBrandingStore } from '@/stores/branding'
import { useToastStore } from '@/stores/toast'
import { extractErrorMessage } from '@/utils/format'

const router = useRouter()
const authStore = useAuthStore()
const brandingStore = useBrandingStore()
const toast = useToastStore()

const errorMsg = ref('')
const form = reactive({
  name: '',
  email: '',
  phone: '',
  department: '',
  password: '',
  password_confirmation: '',
})

async function handleRegister() {
  errorMsg.value = ''
  try {
    await authStore.register({
      name: form.name,
      email: form.email,
      phone: form.phone || null,
      department: form.department || null,
      password: form.password,
      password_confirmation: form.password_confirmation,
    })
    toast.success('Akun berhasil dibuat. Selamat datang!')
    router.push({ name: 'catalog' })
  } catch (err) {
    errorMsg.value = extractErrorMessage(err)
  }
}
</script>

<template>
  <div class="min-h-screen flex flex-col retro-canvas">
    <header class="border-b-2 border-slate-900 bg-white">
      <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
        <router-link :to="{ name: 'home' }" class="flex items-center gap-2.5 min-w-0">
          <div class="flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden rounded-xl border-2 border-slate-900 bg-[#F95738] text-white shadow-[2px_2px_0_#111827]">
            <img v-if="brandingStore.logoUrl" :src="brandingStore.logoUrl" :alt="brandingStore.siteName" class="h-full w-full object-contain bg-white p-0.5" />
            <Clapperboard v-else class="h-5 w-5" />
          </div>
          <div class="leading-tight min-w-0">
            <span class="block truncate text-sm font-extrabold text-slate-900">{{ brandingStore.siteName }}</span>
            <span class="block truncate text-[10px] font-bold tracking-wider text-slate-500 uppercase">{{ brandingStore.siteTagline }}</span>
          </div>
        </router-link>

        <div class="flex items-center gap-3">
          <router-link :to="{ name: 'home' }" class="hidden sm:inline text-sm font-bold text-slate-700 hover:text-[#F95738]">Beranda</router-link>
          <router-link :to="{ name: 'login' }" class="retro-btn bg-white px-4 py-1.5 text-xs text-slate-900 hover:bg-[#F9F6EE]">Masuk</router-link>
        </div>
      </div>
    </header>

    <main class="flex flex-1 items-center justify-center px-4 py-10 sm:py-14">
      <div class="w-full max-w-md retro-window">
        <div class="flex items-center justify-between border-b-2 border-slate-900 bg-[#F95738] px-4 py-2.5">
          <div class="flex items-center gap-1.5">
            <span class="h-3 w-3 rounded-full border-2 border-slate-900 bg-white" />
            <span class="h-3 w-3 rounded-full border-2 border-slate-900 bg-[#FDCB35]" />
            <span class="h-3 w-3 rounded-full border-2 border-slate-900 bg-emerald-400" />
          </div>
          <span class="font-mono text-[11px] font-extrabold tracking-widest text-white uppercase">AUTH • DAFTAR</span>
          <span class="font-mono text-[11px] font-bold text-white/90">v1.0</span>
        </div>

        <div class="p-6 sm:p-8 bg-white">
          <div class="text-center">
            <div class="mx-auto flex h-14 w-14 items-center justify-center overflow-hidden rounded-2xl border-2 border-slate-900 bg-[#FDCB35] shadow-[3px_3px_0_#111827]">
              <img v-if="brandingStore.logoUrl" :src="brandingStore.logoUrl" :alt="brandingStore.siteName" class="h-full w-full object-contain bg-white p-1" />
              <UserPlus v-else class="h-7 w-7 text-slate-900" />
            </div>
            <h1 class="mt-4 text-2xl font-extrabold text-slate-900">Buat Akun Baru</h1>
            <p class="mt-1 text-xs font-medium text-slate-500">
              Mulai pinjam peralatan di {{ brandingStore.siteName }}.
            </p>
          </div>

          <a
            href="/api/auth/google/redirect"
            class="mt-5 flex w-full items-center justify-center gap-2.5 retro-btn bg-white px-4 py-2.5 text-sm text-slate-900 hover:bg-[#F9F6EE]"
          >
            <svg class="h-4 w-4" viewBox="0 0 24 24" aria-hidden="true">
              <path fill="#4285F4" d="M23.52 12.27c0-.85-.08-1.68-.22-2.48H12v4.69h6.46a5.52 5.52 0 0 1-2.4 3.62v3h3.88c2.27-2.09 3.58-5.17 3.58-8.83z" />
              <path fill="#34A853" d="M12 24c3.24 0 5.95-1.07 7.94-2.9l-3.88-3c-1.07.72-2.45 1.15-4.06 1.15-3.12 0-5.77-2.11-6.72-4.95H1.27v3.11A12 12 0 0 0 12 24z" />
              <path fill="#FBBC05" d="M5.28 14.3a7.2 7.2 0 0 1 0-4.6V6.59H1.27a12 12 0 0 0 0 10.82l4.01-3.11z" />
              <path fill="#EA4335" d="M12 4.75c1.76 0 3.34.61 4.58 1.8l3.44-3.44A11.95 11.95 0 0 0 12 0 12 12 0 0 0 1.27 6.59l4.01 3.11c.95-2.84 3.6-4.95 6.72-4.95z" />
            </svg>
            Daftar Cepat dengan Google
          </a>

          <div class="my-5 flex items-center gap-3">
            <div class="h-0.5 flex-1 bg-slate-200" />
            <span class="text-[10px] font-extrabold uppercase tracking-widest text-slate-400">atau isi formulir</span>
            <div class="h-0.5 flex-1 bg-slate-200" />
          </div>

          <form class="space-y-3.5" @submit.prevent="handleRegister">
            <div v-if="errorMsg" class="flex items-start gap-2 rounded-xl border-2 border-slate-900 bg-rose-100 p-3 text-xs font-bold text-rose-800">
              <AlertCircle class="h-4 w-4 shrink-0 mt-0.5" />
              <p>{{ errorMsg }}</p>
            </div>

            <div>
              <label class="mb-1 block text-[11px] font-extrabold uppercase tracking-wider text-slate-900">Nama Lengkap <span class="text-[#F95738]">*</span></label>
              <input v-model="form.name" type="text" required placeholder="Contoh: Andi Wijaya" class="w-full retro-input px-3.5 py-2 text-sm font-medium" />
            </div>

            <div>
              <label class="mb-1 block text-[11px] font-extrabold uppercase tracking-wider text-slate-900">Email <span class="text-[#F95738]">*</span></label>
              <input v-model="form.email" type="email" required placeholder="nama@domain.com" class="w-full retro-input px-3.5 py-2 text-sm font-medium" />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>
                <label class="mb-1 block text-[11px] font-extrabold uppercase tracking-wider text-slate-900">No. Telepon</label>
                <input v-model="form.phone" type="text" placeholder="0812xxxxxxxx" class="w-full retro-input px-3 py-2 text-sm font-medium" />
              </div>
              <div>
                <label class="mb-1 block text-[11px] font-extrabold uppercase tracking-wider text-slate-900">Divisi / Lembaga</label>
                <input v-model="form.department" type="text" placeholder="Dokumentasi / BEM" class="w-full retro-input px-3 py-2 text-sm font-medium" />
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>
                <label class="mb-1 block text-[11px] font-extrabold uppercase tracking-wider text-slate-900">Password <span class="text-[#F95738]">*</span></label>
                <input v-model="form.password" type="password" required minlength="6" placeholder="Min. 6 karakter" class="w-full retro-input px-3 py-2 text-sm font-medium" />
              </div>
              <div>
                <label class="mb-1 block text-[11px] font-extrabold uppercase tracking-wider text-slate-900">Konfirmasi <span class="text-[#F95738]">*</span></label>
                <input v-model="form.password_confirmation" type="password" required minlength="6" placeholder="Ulangi" class="w-full retro-input px-3 py-2 text-sm font-medium" />
              </div>
            </div>

            <button
              type="submit"
              :disabled="authStore.loading"
              class="w-full retro-btn bg-[#F95738] py-3 text-sm text-white hover:bg-[#E54628]"
            >
              {{ authStore.loading ? 'Mendaftarkan...' : 'Buat Akun Sekarang' }}
            </button>
          </form>

          <p class="mt-6 text-center text-xs font-semibold text-slate-600">
            Sudah punya akun?
            <router-link :to="{ name: 'login' }" class="font-extrabold text-[#F95738] hover:underline">
              Masuk di sini →
            </router-link>
          </p>
        </div>
      </div>
    </main>

    <footer class="border-t-2 border-slate-900 bg-white">
      <div class="mx-auto flex max-w-7xl flex-col gap-2 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8 text-xs font-bold text-slate-700">
        <p>{{ brandingStore.siteName }} <span class="font-medium text-slate-500">· © {{ new Date().getFullYear() }} All rights reserved.</span></p>
        <div class="flex items-center gap-4">
          <router-link :to="{ name: 'home' }" class="hover:text-[#F95738]">Beranda</router-link>
          <router-link :to="{ name: 'login' }" class="hover:text-[#F95738]">Masuk</router-link>
        </div>
      </div>
    </footer>
  </div>
</template>

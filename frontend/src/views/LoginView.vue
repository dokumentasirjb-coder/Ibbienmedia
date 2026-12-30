<script setup>
import { computed, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { Clapperboard, AlertCircle, Mail, Lock, User } from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'
import { useBrandingStore } from '@/stores/branding'
import { useToastStore } from '@/stores/toast'
import { extractErrorMessage } from '@/utils/format'

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()
const brandingStore = useBrandingStore()
const toast = useToastStore()

const errorMsg = ref('')
const form = reactive({
  email: '',
  password: '',
})

const googleError = computed(() => {
  const err = route.query.error
  if (err === 'google_not_configured') {
    return 'Login Google belum dikonfigurasi oleh admin (tambahkan GOOGLE_CLIENT_ID & GOOGLE_CLIENT_SECRET di backend/.env).'
  }
  if (err === 'account_inactive') {
    return 'Akun Google Anda sedang dinonaktifkan. Hubungi administrator.'
  }
  if (err === 'google_failed') {
    return 'Gagal masuk menggunakan akun Google. Silakan coba lagi.'
  }
  return ''
})

function fillDemo(email) {
  form.email = email
  form.password = 'password'
}

async function handleLogin() {
  errorMsg.value = ''
  try {
    const data = await authStore.login({
      email: form.email,
      password: form.password,
    })
    toast.success(`Selamat datang, ${data.user.name}!`)
    const redirect = route.query.redirect
    if (redirect && typeof redirect === 'string') {
      router.push(redirect)
    } else if (data.user.role === 'admin') {
      router.push({ name: 'admin-dashboard' })
    } else {
      router.push({ name: 'catalog' })
    }
  } catch (err) {
    errorMsg.value = extractErrorMessage(err)
  }
}
</script>

<template>
  <div class="min-h-screen flex flex-col retro-canvas">
    <!-- Top Retro Navbar (matches Screenshot 3) -->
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
          <router-link :to="{ name: 'catalog' }" class="hidden sm:inline text-sm font-bold text-slate-700 hover:text-[#F95738]">Katalog</router-link>
          <router-link :to="{ name: 'register' }" class="retro-btn bg-[#FDCB35] px-4 py-1.5 text-xs text-slate-900">Daftar Gratis</router-link>
        </div>
      </div>
    </header>

    <!-- Centered Retro Auth Window -->
    <main class="flex flex-1 items-center justify-center px-4 py-10 sm:py-14">
      <div class="w-full max-w-md retro-window">
        <div class="flex items-center justify-between border-b-2 border-slate-900 bg-[#F95738] px-4 py-2.5">
          <div class="flex items-center gap-1.5">
            <span class="h-3 w-3 rounded-full border-2 border-slate-900 bg-white" />
            <span class="h-3 w-3 rounded-full border-2 border-slate-900 bg-[#FDCB35]" />
            <span class="h-3 w-3 rounded-full border-2 border-slate-900 bg-emerald-400" />
          </div>
          <span class="font-mono text-[11px] font-extrabold tracking-widest text-white uppercase">AUTH • LOGIN</span>
          <span class="font-mono text-[11px] font-bold text-white/90">v1.0</span>
        </div>

        <div class="p-6 sm:p-8 bg-white">
          <div class="text-center">
            <div class="mx-auto flex h-14 w-14 items-center justify-center overflow-hidden rounded-2xl border-2 border-slate-900 bg-[#FDCB35] shadow-[3px_3px_0_#111827]">
              <img v-if="brandingStore.logoUrl" :src="brandingStore.logoUrl" :alt="brandingStore.siteName" class="h-full w-full object-contain bg-white p-1" />
              <User v-else class="h-7 w-7 text-slate-900" />
            </div>
            <h1 class="mt-4 text-2xl font-extrabold text-slate-900">Selamat Datang Kembali!</h1>
            <p class="mt-1 text-xs font-medium text-slate-500">
              Masuk ke akun Anda untuk mengelola peminjaman alat.
            </p>
          </div>

          <div v-if="googleError" class="mt-5 flex items-start gap-2 rounded-xl border-2 border-slate-900 bg-[#FDCB35]/35 p-3 text-xs font-bold text-slate-900">
            <AlertCircle class="h-4 w-4 shrink-0 mt-0.5 text-[#F95738]" />
            <p>{{ googleError }}</p>
          </div>

          <form class="mt-6 space-y-4" @submit.prevent="handleLogin">
            <div v-if="errorMsg" class="flex items-start gap-2 rounded-xl border-2 border-slate-900 bg-rose-100 p-3 text-xs font-bold text-rose-800">
              <AlertCircle class="h-4 w-4 shrink-0 mt-0.5" />
              <p>{{ errorMsg }}</p>
            </div>

            <div>
              <label class="mb-1.5 block text-[11px] font-extrabold uppercase tracking-wider text-slate-900">
                Alamat Email <span class="text-[#F95738]">*</span>
              </label>
              <div class="relative">
                <Mail class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-500" />
                <input
                  v-model="form.email"
                  type="email"
                  required
                  autocomplete="email"
                  placeholder="nama@domain.com"
                  class="w-full retro-input py-2.5 pl-10 pr-3.5 text-sm font-medium"
                />
              </div>
            </div>

            <div>
              <label class="mb-1.5 block text-[11px] font-extrabold uppercase tracking-wider text-slate-900">
                Password Akun <span class="text-[#F95738]">*</span>
              </label>
              <div class="relative">
                <Lock class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-500" />
                <input
                  v-model="form.password"
                  type="password"
                  required
                  autocomplete="current-password"
                  placeholder="••••••••"
                  class="w-full retro-input py-2.5 pl-10 pr-3.5 text-sm font-medium"
                />
              </div>
            </div>

            <button
              type="submit"
              :disabled="authStore.loading"
              class="w-full retro-btn bg-[#F95738] py-3 text-sm text-white hover:bg-[#E54628]"
            >
              {{ authStore.loading ? 'Memproses...' : 'Masuk ke Akun Sekarang' }}
            </button>
          </form>

          <div class="my-5 flex items-center gap-3">
            <div class="h-0.5 flex-1 bg-slate-200" />
            <span class="text-[10px] font-extrabold uppercase tracking-widest text-slate-400">atau</span>
            <div class="h-0.5 flex-1 bg-slate-200" />
          </div>

          <a
            href="/api/auth/google/redirect"
            class="flex w-full items-center justify-center gap-2.5 retro-btn bg-white px-4 py-2.5 text-sm text-slate-900 hover:bg-[#F9F6EE]"
          >
            <svg class="h-4 w-4" viewBox="0 0 24 24" aria-hidden="true">
              <path fill="#4285F4" d="M23.52 12.27c0-.85-.08-1.68-.22-2.48H12v4.69h6.46a5.52 5.52 0 0 1-2.4 3.62v3h3.88c2.27-2.09 3.58-5.17 3.58-8.83z" />
              <path fill="#34A853" d="M12 24c3.24 0 5.95-1.07 7.94-2.9l-3.88-3c-1.07.72-2.45 1.15-4.06 1.15-3.12 0-5.77-2.11-6.72-4.95H1.27v3.11A12 12 0 0 0 12 24z" />
              <path fill="#FBBC05" d="M5.28 14.3a7.2 7.2 0 0 1 0-4.6V6.59H1.27a12 12 0 0 0 0 10.82l4.01-3.11z" />
              <path fill="#EA4335" d="M12 4.75c1.76 0 3.34.61 4.58 1.8l3.44-3.44A11.95 11.95 0 0 0 12 0 12 12 0 0 0 1.27 6.59l4.01 3.11c.95-2.84 3.6-4.95 6.72-4.95z" />
            </svg>
            Masuk dengan Akun Google
          </a>

          <!-- Demo Accounts -->
          <div class="mt-5 rounded-xl border-2 border-slate-900 bg-[#F9F6EE] p-3.5">
            <p class="text-[10px] font-extrabold uppercase tracking-wider text-slate-600">Akun Demo (Klik isi otomatis)</p>
            <div class="mt-2 grid grid-cols-1 sm:grid-cols-2 gap-2">
              <button
                type="button"
                class="rounded-lg border-2 border-slate-900 bg-[#FDCB35] px-2.5 py-1.5 text-left text-xs hover:bg-[#F3BE22] transition"
                @click="fillDemo('admin@ibbienmedia.local')"
              >
                <span class="block font-extrabold text-slate-900">Admin</span>
                <span class="block truncate font-medium text-slate-800">admin@ibbienmedia.local</span>
              </button>
              <button
                type="button"
                class="rounded-lg border-2 border-slate-900 bg-white px-2.5 py-1.5 text-left text-xs hover:bg-slate-100 transition"
                @click="fillDemo('anggota@ibbienmedia.local')"
              >
                <span class="block font-extrabold text-slate-900">Anggota</span>
                <span class="block truncate font-medium text-slate-600">anggota@ibbienmedia.local</span>
              </button>
            </div>
            <p class="mt-2 text-[10px] font-semibold text-slate-600">Password default: <code class="font-mono font-extrabold text-slate-900">password</code></p>
          </div>

          <p class="mt-6 text-center text-xs font-semibold text-slate-600">
            Belum memiliki akun?
            <router-link :to="{ name: 'register' }" class="font-extrabold text-[#F95738] hover:underline">
              Daftar Gratis Sekarang →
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
          <router-link :to="{ name: 'register' }" class="hover:text-[#F95738]">Daftar Akun</router-link>
        </div>
      </div>
    </footer>
  </div>
</template>

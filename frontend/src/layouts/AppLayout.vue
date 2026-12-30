<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import {
  Clapperboard,
  Menu,
  X,
  LogOut,
  User,
  LayoutDashboard,
  ChevronDown,
  ShoppingBag,
} from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'
import { useBrandingStore } from '@/stores/branding'
import { useCartStore } from '@/stores/cart'
import { useToastStore } from '@/stores/toast'
import LoanModal from '@/components/LoanModal.vue'

const authStore = useAuthStore()
const brandingStore = useBrandingStore()
const cartStore = useCartStore()
const toast = useToastStore()
const router = useRouter()

const mobileOpen = ref(false)
const userMenuOpen = ref(false)

async function handleLogout() {
  userMenuOpen.value = false
  mobileOpen.value = false
  await authStore.logout()
  toast.success('Anda berhasil keluar.')
  router.push({ name: 'home' })
}
</script>

<template>
  <div class="min-h-screen flex flex-col retro-canvas overflow-x-hidden">
    <header class="sticky top-0 z-40 border-b-2 border-slate-900 bg-white">
      <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8 gap-3">
        <!-- Brand -->
        <router-link :to="{ name: 'home' }" class="flex items-center gap-2.5 min-w-0 shrink-0">
          <div class="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-xl border-2 border-slate-900 bg-[#F95738] text-white shadow-[2px_2px_0_#111827]">
            <img v-if="brandingStore.logoUrl" :src="brandingStore.logoUrl" :alt="brandingStore.siteName" class="h-full w-full object-contain bg-white p-0.5" />
            <Clapperboard v-else class="h-5 w-5 text-white" />
          </div>
          <div class="leading-tight min-w-0">
            <span class="block truncate text-sm font-extrabold tracking-tight text-slate-900">{{ brandingStore.siteName }}</span>
            <span class="block truncate text-[10px] font-bold tracking-wider text-slate-500 uppercase">{{ brandingStore.siteTagline }}</span>
          </div>
        </router-link>

        <!-- Center Nav -->
        <nav class="hidden md:flex items-center gap-1 lg:gap-2">
          <router-link
            :to="{ name: 'home' }"
            class="rounded-lg px-3 py-1.5 text-sm font-bold text-slate-700 hover:text-[#F95738] transition"
            exact-active-class="!text-[#F95738]"
          >
            Beranda
          </router-link>
          <router-link
            :to="{ name: 'catalog' }"
            class="rounded-lg px-3 py-1.5 text-sm font-bold text-slate-700 hover:text-[#F95738] transition"
            active-class="!text-[#F95738]"
          >
            Katalog Alat
          </router-link>
          <router-link
            v-if="authStore.isAuthenticated"
            :to="{ name: 'my-loans' }"
            class="rounded-lg px-3 py-1.5 text-sm font-bold text-slate-700 hover:text-[#F95738] transition"
            active-class="!text-[#F95738]"
          >
            Peminjaman
          </router-link>
          <router-link
            v-if="authStore.isAdmin"
            :to="{ name: 'admin-dashboard' }"
            class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-sm font-bold text-slate-900 hover:text-[#F95738] transition"
          >
            Admin Panel
            <span class="rounded-md border-2 border-slate-900 bg-[#FDCB35] px-1.5 py-0.5 text-[10px] font-extrabold leading-none text-slate-900">PRO</span>
          </router-link>
        </nav>

        <!-- Right Actions -->
        <div class="hidden md:flex items-center gap-2.5 shrink-0">
          <button
            type="button"
            class="relative inline-flex items-center gap-1.5 retro-btn bg-white px-3 py-1.5 text-xs text-slate-900 hover:bg-[#F9F6EE]"
            @click="cartStore.openModal()"
          >
            <ShoppingBag class="h-4 w-4 text-[#F95738]" />
            <span>Keranjang</span>
            <span
              v-if="cartStore.itemCount > 0"
              class="ml-0.5 flex h-5 min-w-5 items-center justify-center rounded-full border-2 border-slate-900 bg-[#F95738] px-1 text-[10px] font-extrabold text-white"
            >
              {{ cartStore.itemCount }}
            </span>
          </button>

          <template v-if="authStore.isAuthenticated">
            <div class="relative">
              <button
                type="button"
                class="flex items-center gap-2 retro-btn bg-[#FDCB35] px-3 py-1.5 text-xs text-slate-900"
                @click="userMenuOpen = !userMenuOpen"
              >
                <div class="flex h-6 w-6 items-center justify-center overflow-hidden rounded-md border border-slate-900 bg-white text-[11px] font-extrabold text-slate-900">
                  <img v-if="authStore.user?.avatar_url" :src="authStore.user.avatar_url" alt="" class="h-full w-full object-cover" />
                  <span v-else>{{ authStore.user?.name?.charAt(0)?.toUpperCase() || 'U' }}</span>
                </div>
                <span class="max-w-[120px] truncate">{{ authStore.user?.name }}</span>
                <ChevronDown class="h-3.5 w-3.5" />
              </button>

              <div v-if="userMenuOpen" class="fixed inset-0 z-10" @click="userMenuOpen = false" />
              <div
                v-if="userMenuOpen"
                class="absolute right-0 z-20 mt-2 w-56 retro-card-sm overflow-hidden py-1"
              >
                <div class="border-b-2 border-slate-900 bg-[#F9F6EE] px-4 py-2.5">
                  <p class="truncate text-xs font-extrabold text-slate-900">{{ authStore.user?.name }}</p>
                  <p class="truncate text-[11px] font-medium text-slate-600">{{ authStore.user?.email }}</p>
                </div>
                <router-link :to="{ name: 'profile' }" class="flex items-center gap-2 px-4 py-2 text-sm font-bold text-slate-800 hover:bg-[#FDCB35]/30" @click="userMenuOpen = false">
                  <User class="h-4 w-4" />
                  Profil Saya
                </router-link>
                <router-link v-if="authStore.isAdmin" :to="{ name: 'admin-dashboard' }" class="flex items-center gap-2 px-4 py-2 text-sm font-bold text-slate-800 hover:bg-[#FDCB35]/30" @click="userMenuOpen = false">
                  <LayoutDashboard class="h-4 w-4" />
                  Dashboard Admin
                </router-link>
                <button type="button" class="flex w-full items-center gap-2 px-4 py-2 text-left text-sm font-bold text-[#F95738] hover:bg-rose-50" @click="handleLogout">
                  <LogOut class="h-4 w-4" />
                  Keluar
                </button>
              </div>
            </div>
          </template>
          <template v-else>
            <router-link :to="{ name: 'login' }" class="px-3 py-1.5 text-sm font-bold text-slate-800 hover:text-[#F95738] transition">
              Masuk
            </router-link>
            <router-link :to="{ name: 'register' }" class="retro-btn bg-[#FDCB35] px-4 py-1.5 text-xs text-slate-900 hover:bg-[#F3BE22]">
              Daftar Gratis
            </router-link>
          </template>
        </div>

        <!-- Mobile Actions -->
        <div class="flex items-center gap-1.5 md:hidden shrink-0">
          <button
            type="button"
            class="relative rounded-xl border-2 border-slate-900 bg-white p-2 text-slate-900 shadow-[2px_2px_0_#111827]"
            @click="cartStore.openModal()"
          >
            <ShoppingBag class="h-4 w-4 text-[#F95738]" />
            <span
              v-if="cartStore.itemCount > 0"
              class="absolute -right-1.5 -top-1.5 flex h-5 min-w-5 items-center justify-center rounded-full border-2 border-slate-900 bg-[#FDCB35] px-1 text-[10px] font-extrabold text-slate-900"
            >
              {{ cartStore.itemCount }}
            </span>
          </button>
          <button
            type="button"
            class="rounded-xl border-2 border-slate-900 bg-[#FDCB35] p-2 text-slate-900 shadow-[2px_2px_0_#111827]"
            @click="mobileOpen = !mobileOpen"
          >
            <X v-if="mobileOpen" class="h-5 w-5" />
            <Menu v-else class="h-5 w-5" />
          </button>
        </div>
      </div>

      <!-- Mobile menu -->
      <div v-if="mobileOpen" class="border-t-2 border-slate-900 bg-white px-4 py-3 md:hidden space-y-1.5">
        <router-link :to="{ name: 'home' }" class="block rounded-xl px-3 py-2 text-sm font-bold text-slate-800 hover:bg-[#F9F6EE]" exact-active-class="bg-[#FDCB35] border-2 border-slate-900" @click="mobileOpen = false">Beranda</router-link>
        <router-link :to="{ name: 'catalog' }" class="block rounded-xl px-3 py-2 text-sm font-bold text-slate-800 hover:bg-[#F9F6EE]" active-class="bg-[#FDCB35] border-2 border-slate-900" @click="mobileOpen = false">Katalog Alat</router-link>
        <router-link v-if="authStore.isAuthenticated" :to="{ name: 'my-loans' }" class="block rounded-xl px-3 py-2 text-sm font-bold text-slate-800 hover:bg-[#F9F6EE]" active-class="bg-[#FDCB35] border-2 border-slate-900" @click="mobileOpen = false">Peminjaman Saya</router-link>
        <router-link v-if="authStore.isAuthenticated" :to="{ name: 'profile' }" class="block rounded-xl px-3 py-2 text-sm font-bold text-slate-800 hover:bg-[#F9F6EE]" active-class="bg-[#FDCB35] border-2 border-slate-900" @click="mobileOpen = false">Profil Saya</router-link>
        <router-link v-if="authStore.isAdmin" :to="{ name: 'admin-dashboard' }" class="block rounded-xl border-2 border-slate-900 bg-[#F95738] px-3 py-2 text-sm font-bold text-white shadow-[2px_2px_0_#111827]" @click="mobileOpen = false">Admin Panel</router-link>
        <div class="pt-2 border-t-2 border-slate-900/10 flex flex-col gap-2">
          <button v-if="authStore.isAuthenticated" type="button" class="rounded-xl border-2 border-slate-900 bg-rose-50 px-3 py-2 text-left text-sm font-bold text-[#F95738]" @click="handleLogout">Keluar</button>
          <template v-else>
            <router-link :to="{ name: 'login' }" class="retro-btn bg-white px-3 py-2 text-center text-sm text-slate-900" @click="mobileOpen = false">Masuk</router-link>
            <router-link :to="{ name: 'register' }" class="retro-btn bg-[#FDCB35] px-3 py-2 text-center text-sm text-slate-900" @click="mobileOpen = false">Daftar Gratis</router-link>
          </template>
        </div>
      </div>
    </header>

    <main class="flex-1">
      <router-view />
    </main>

    <!-- Sticky Mobile Cart Bar -->
    <Transition name="slide-up">
      <div
        v-if="cartStore.itemCount > 0 && !cartStore.modalOpen"
        class="fixed inset-x-3 bottom-3 z-30 md:hidden"
      >
        <button
          type="button"
          class="flex w-full items-center justify-between rounded-2xl border-2 border-slate-900 bg-[#FDCB35] px-4 py-3 text-slate-900 shadow-[4px_4px_0_#111827]"
          @click="cartStore.openModal()"
        >
          <div class="flex items-center gap-2.5">
            <span class="flex h-7 w-7 items-center justify-center rounded-lg border-2 border-slate-900 bg-[#F95738] text-xs font-extrabold text-white">
              {{ cartStore.itemCount }}
            </span>
            <span class="text-sm font-extrabold">{{ cartStore.totalUnits }} unit di keranjang</span>
          </div>
          <span class="text-xs font-extrabold uppercase tracking-wider underline decoration-2">Ajukan →</span>
        </button>
      </div>
    </Transition>

    <footer class="border-t-2 border-slate-900 bg-white mt-16">
      <div class="mx-auto flex max-w-7xl flex-col gap-3 px-4 py-6 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
        <div class="flex items-center gap-2.5">
          <div class="flex h-7 w-7 shrink-0 items-center justify-center overflow-hidden rounded-lg border-2 border-slate-900 bg-[#F95738] text-white">
            <img v-if="brandingStore.logoUrl" :src="brandingStore.logoUrl" :alt="brandingStore.siteName" class="h-full w-full object-contain bg-white p-0.5" />
            <Clapperboard v-else class="h-3.5 w-3.5" />
          </div>
          <p class="text-xs font-bold text-slate-900">
            {{ brandingStore.siteName }}
            <span class="font-medium text-slate-500">· © {{ new Date().getFullYear() }} All rights reserved.</span>
          </p>
        </div>
        <div class="flex flex-wrap items-center gap-4 text-xs font-bold text-slate-700">
          <router-link :to="{ name: 'home' }" class="hover:text-[#F95738]">Beranda</router-link>
          <router-link :to="{ name: 'catalog' }" class="hover:text-[#F95738]">Katalog</router-link>
          <router-link :to="{ name: 'register' }" class="hover:text-[#F95738]">Daftar Akun</router-link>
        </div>
      </div>
    </footer>

    <LoanModal :open="cartStore.modalOpen" @close="cartStore.closeModal()" />
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import {
  Clapperboard,
  LayoutDashboard,
  ClipboardList,
  Package,
  Tags,
  Users,
  Settings,
  ArrowLeft,
  Menu,
  X,
  LogOut,
} from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'
import { useBrandingStore } from '@/stores/branding'
import { useToastStore } from '@/stores/toast'

const authStore = useAuthStore()
const brandingStore = useBrandingStore()
const toast = useToastStore()
const router = useRouter()

const drawerOpen = ref(false)

const navItems = [
  { to: { name: 'admin-dashboard' }, label: 'Dashboard', icon: LayoutDashboard, exact: true },
  { to: { name: 'admin-loans' }, label: 'Kelola Peminjaman', icon: ClipboardList },
  { to: { name: 'admin-items' }, label: 'Inventaris Alat', icon: Package },
  { to: { name: 'admin-categories' }, label: 'Kategori', icon: Tags },
  { to: { name: 'admin-users' }, label: 'Pengguna', icon: Users },
  { to: { name: 'admin-settings' }, label: 'Pengaturan Tampilan', icon: Settings },
]

async function handleLogout() {
  await authStore.logout()
  toast.success('Anda berhasil keluar.')
  router.push({ name: 'home' })
}
</script>

<template>
  <div class="min-h-screen flex retro-canvas overflow-x-hidden">
    <!-- Desktop Sidebar -->
    <aside class="hidden lg:flex lg:w-64 lg:flex-col lg:fixed lg:inset-y-0 bg-white text-slate-900 border-r-2 border-slate-900">
      <div class="flex h-16 items-center gap-2.5 px-5 border-b-2 border-slate-900 bg-[#FDCB35]">
        <div class="flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden rounded-xl border-2 border-slate-900 bg-white text-[#F95738] shadow-[2px_2px_0_#111827]">
          <img v-if="brandingStore.logoUrl" :src="brandingStore.logoUrl" :alt="brandingStore.siteName" class="h-full w-full object-contain p-0.5" />
          <Clapperboard v-else class="h-5 w-5" />
        </div>
        <div class="leading-tight min-w-0">
          <p class="truncate text-sm font-extrabold text-slate-900">{{ brandingStore.siteName }}</p>
          <p class="text-[10px] font-extrabold tracking-widest text-slate-800 uppercase">Admin Panel</p>
        </div>
      </div>

      <nav class="flex-1 space-y-2 px-3 py-5 overflow-y-auto">
        <router-link
          v-for="nav in navItems"
          :key="nav.label"
          :to="nav.to"
          class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-bold text-slate-700 border-2 border-transparent hover:border-slate-900 hover:bg-[#F9F6EE] transition"
          :exact-active-class="nav.exact ? '!bg-[#F95738] !text-white !border-slate-900 shadow-[3px_3px_0_#111827]' : ''"
          :active-class="!nav.exact ? '!bg-[#F95738] !text-white !border-slate-900 shadow-[3px_3px_0_#111827]' : ''"
        >
          <component :is="nav.icon" class="h-4 w-4 shrink-0" />
          {{ nav.label }}
        </router-link>
      </nav>

      <div class="border-t-2 border-slate-900 bg-[#F9F6EE] p-3 space-y-2">
        <router-link
          :to="{ name: 'catalog' }"
          class="flex items-center gap-2.5 retro-btn bg-white px-3.5 py-2 text-xs text-slate-900"
        >
          <ArrowLeft class="h-4 w-4" />
          Kembali ke Katalog
        </router-link>
        <button
          type="button"
          class="flex w-full items-center gap-2.5 retro-btn bg-rose-50 px-3.5 py-2 text-xs text-[#F95738]"
          @click="handleLogout"
        >
          <LogOut class="h-4 w-4" />
          Keluar
        </button>
      </div>
    </aside>

    <!-- Mobile Drawer -->
    <Transition name="fade">
      <div v-if="drawerOpen" class="fixed inset-0 z-50 lg:hidden">
        <div class="fixed inset-0 bg-slate-950/50 backdrop-blur-[1px]" @click="drawerOpen = false" />
        <aside class="relative flex h-full w-72 max-w-[85vw] flex-col bg-white text-slate-900 border-r-2 border-slate-900 shadow-2xl">
          <div class="flex h-16 items-center justify-between px-5 border-b-2 border-slate-900 bg-[#FDCB35]">
            <div class="flex items-center gap-2 min-w-0">
              <img v-if="brandingStore.logoUrl" :src="brandingStore.logoUrl" alt="" class="h-7 w-7 rounded-lg border-2 border-slate-900 bg-white object-contain p-0.5 shrink-0" />
              <span class="truncate text-sm font-extrabold text-slate-900">{{ brandingStore.siteName }} Admin</span>
            </div>
            <button type="button" class="rounded-lg border-2 border-slate-900 bg-white p-1 text-slate-900 shrink-0" @click="drawerOpen = false">
              <X class="h-4 w-4" />
            </button>
          </div>
          <nav class="flex-1 space-y-2 px-3 py-4 overflow-y-auto">
            <router-link
              v-for="nav in navItems"
              :key="nav.label"
              :to="nav.to"
              class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-bold text-slate-700 border-2 border-transparent hover:border-slate-900 hover:bg-[#F9F6EE]"
              :exact-active-class="nav.exact ? '!bg-[#F95738] !text-white !border-slate-900 shadow-[3px_3px_0_#111827]' : ''"
              :active-class="!nav.exact ? '!bg-[#F95738] !text-white !border-slate-900 shadow-[3px_3px_0_#111827]' : ''"
              @click="drawerOpen = false"
            >
              <component :is="nav.icon" class="h-4 w-4 shrink-0" />
              {{ nav.label }}
            </router-link>
          </nav>
          <div class="border-t-2 border-slate-900 bg-[#F9F6EE] p-3 space-y-2">
            <router-link :to="{ name: 'catalog' }" class="flex items-center gap-2.5 retro-btn bg-white px-3.5 py-2 text-xs text-slate-900" @click="drawerOpen = false">
              <ArrowLeft class="h-4 w-4" />
              Kembali ke Katalog
            </router-link>
            <button type="button" class="flex w-full items-center gap-2.5 retro-btn bg-rose-50 px-3.5 py-2 text-xs text-[#F95738]" @click="handleLogout">
              <LogOut class="h-4 w-4" />
              Keluar
            </button>
          </div>
        </aside>
      </div>
    </Transition>

    <!-- Main Area -->
    <div class="flex flex-1 flex-col lg:pl-64 min-w-0">
      <header class="sticky top-0 z-30 flex h-16 items-center justify-between gap-3 border-b-2 border-slate-900 bg-white px-4 sm:px-6 lg:px-8">
        <div class="flex items-center gap-2.5 min-w-0">
          <button
            type="button"
            class="rounded-xl border-2 border-slate-900 bg-[#FDCB35] p-2 text-slate-900 shadow-[2px_2px_0_#111827] lg:hidden shrink-0"
            @click="drawerOpen = true"
          >
            <Menu class="h-5 w-5" />
          </button>
          <span class="truncate text-sm font-extrabold text-slate-900">Panel Pengelolaan Inventaris</span>
        </div>

        <div class="flex items-center gap-2.5 shrink-0">
          <div class="hidden sm:block text-right">
            <p class="text-xs font-extrabold text-slate-900">{{ authStore.user?.name }}</p>
            <p class="text-[11px] font-medium text-slate-500">{{ authStore.user?.department || 'Administrator' }}</p>
          </div>
          <div class="flex h-9 w-9 items-center justify-center rounded-xl border-2 border-slate-900 bg-[#FDCB35] text-xs font-extrabold text-slate-900 shadow-[2px_2px_0_#111827]">
            {{ authStore.user?.name?.charAt(0)?.toUpperCase() || 'A' }}
          </div>
        </div>
      </header>

      <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto min-w-0">
        <router-view />
      </main>
    </div>
  </div>
</template>

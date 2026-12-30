<script setup>
import { onMounted, reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { Search, SlidersHorizontal, ChevronLeft, ChevronRight } from 'lucide-vue-next'
import { catalogApi } from '@/api/catalog'
import { useCartStore } from '@/stores/cart'
import ItemCard from '@/components/ItemCard.vue'
import EmptyState from '@/components/EmptyState.vue'

const route = useRoute()
const router = useRouter()
const cartStore = useCartStore()

const categories = ref([])
const items = ref([])
const meta = ref({ current_page: 1, last_page: 1, total: 0 })
const loading = ref(true)

const filters = reactive({
  search: route.query.search || '',
  category_id: route.query.category_id ? Number(route.query.category_id) : '',
  available_only: route.query.available_only === '1',
  page: Number(route.query.page || 1),
})

let debounceTimer = null

async function loadCategories() {
  const { data } = await catalogApi.getCategories()
  categories.value = data.data || []
}

async function loadItems() {
  loading.value = true
  try {
    const params = { per_page: 9, page: filters.page }
    if (filters.search.trim()) params.search = filters.search.trim()
    if (filters.category_id) params.category_id = filters.category_id
    if (filters.available_only) params.available_only = 1

    const { data } = await catalogApi.getItems(params)
    items.value = data.data || []
    meta.value = { current_page: data.current_page, last_page: data.last_page, total: data.total }
  } finally {
    loading.value = false
  }
}

function syncUrl() {
  const query = {}
  if (filters.search.trim()) query.search = filters.search.trim()
  if (filters.category_id) query.category_id = String(filters.category_id)
  if (filters.available_only) query.available_only = '1'
  if (filters.page > 1) query.page = String(filters.page)
  router.replace({ query })
}

function selectCategory(id) {
  filters.category_id = id
  filters.page = 1
  syncUrl()
  loadItems()
}

function toggleAvailable() {
  filters.available_only = !filters.available_only
  filters.page = 1
  syncUrl()
  loadItems()
}

function changePage(page) {
  if (page < 1 || page > meta.value.last_page) return
  filters.page = page
  syncUrl()
  loadItems()
  window.scrollTo({ top: 0, behavior: 'smooth' })
}

function resetFilters() {
  filters.search = ''
  filters.category_id = ''
  filters.available_only = false
  filters.page = 1
  syncUrl()
  loadItems()
}

function openBorrow(item) {
  cartStore.openModal(item)
}

watch(
  () => cartStore.lastSubmittedAt,
  () => loadItems(),
)

watch(
  () => filters.search,
  () => {
    clearTimeout(debounceTimer)
    debounceTimer = setTimeout(() => {
      filters.page = 1
      syncUrl()
      loadItems()
    }, 320)
  },
)

onMounted(async () => {
  await Promise.all([loadCategories(), loadItems()])
})
</script>

<template>
  <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
      <div>
        <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900">Katalog Peralatan</h1>
        <p class="mt-1 text-sm font-medium text-slate-600">Pilih alat yang tersedia, lalu tambahkan ke keranjang atau pinjam langsung.</p>
      </div>
      <span class="w-fit retro-pill bg-[#FDCB35] px-3.5 py-1 text-xs font-extrabold text-slate-900">
        {{ meta.total }} alat ditemukan
      </span>
    </div>

    <!-- Search & Filter Card -->
    <div class="mt-6 retro-card p-4 space-y-4">
      <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
        <div class="relative flex-1">
          <Search class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-600" />
          <input
            v-model="filters.search"
            type="text"
            placeholder="Cari nama alat, kode (IBM-CAM-001), atau merek..."
            class="w-full retro-input py-2.5 pl-10 pr-4 text-sm font-medium"
          />
        </div>

        <button
          type="button"
          class="inline-flex items-center justify-center gap-2 retro-btn px-4 py-2.5 text-xs sm:text-sm whitespace-nowrap"
          :class="filters.available_only ? 'bg-emerald-400 text-slate-900' : 'bg-white text-slate-900'"
          @click="toggleAvailable"
        >
          <SlidersHorizontal class="h-4 w-4" />
          Hanya Tersedia
        </button>
      </div>

      <div class="flex flex-nowrap overflow-x-auto no-scrollbar pb-1 sm:flex-wrap items-center gap-2">
        <button
          type="button"
          class="shrink-0 rounded-full border-2 border-slate-900 px-3.5 py-1.5 text-xs font-extrabold whitespace-nowrap transition"
          :class="!filters.category_id ? 'bg-[#F95738] text-white shadow-[2px_2px_0_#111827]' : 'bg-[#F9F6EE] text-slate-800 hover:bg-[#FDCB35]'"
          @click="selectCategory('')"
        >
          Semua Kategori
        </button>
        <button
          v-for="cat in categories"
          :key="cat.id"
          type="button"
          class="shrink-0 rounded-full border-2 border-slate-900 px-3.5 py-1.5 text-xs font-extrabold whitespace-nowrap transition"
          :class="filters.category_id === cat.id ? 'bg-[#F95738] text-white shadow-[2px_2px_0_#111827]' : 'bg-[#F9F6EE] text-slate-800 hover:bg-[#FDCB35]'"
          @click="selectCategory(cat.id)"
        >
          {{ cat.name }} ({{ cat.items_count }})
        </button>
      </div>
    </div>

    <div v-if="loading" class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
      <div v-for="n in 6" :key="n" class="h-80 animate-pulse rounded-2xl border-2 border-slate-900 bg-white/60" />
    </div>

    <div v-else-if="items.length === 0" class="mt-8">
      <EmptyState
        title="Alat tidak ditemukan"
        description="Coba ubah kata kunci pencarian atau matikan filter untuk melihat seluruh katalog."
      >
        <button type="button" class="retro-btn bg-[#FDCB35] px-4 py-2 text-sm text-slate-900" @click="resetFilters">
          Reset Filter
        </button>
      </EmptyState>
    </div>

    <template v-else>
      <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        <ItemCard v-for="item in items" :key="item.id" :item="item" @borrow="openBorrow" />
      </div>

      <div v-if="meta.last_page > 1" class="mt-10 flex items-center justify-center gap-3">
        <button
          type="button"
          :disabled="meta.current_page <= 1"
          class="inline-flex items-center gap-1 retro-btn bg-white px-4 py-2 text-xs text-slate-900"
          @click="changePage(meta.current_page - 1)"
        >
          <ChevronLeft class="h-4 w-4" />
          Sebelumnya
        </button>
        <span class="retro-pill bg-[#FDCB35] px-4 py-1.5 text-xs font-extrabold text-slate-900">
          {{ meta.current_page }} / {{ meta.last_page }}
        </span>
        <button
          type="button"
          :disabled="meta.current_page >= meta.last_page"
          class="inline-flex items-center gap-1 retro-btn bg-white px-4 py-2 text-xs text-slate-900"
          @click="changePage(meta.current_page + 1)"
        >
          Berikutnya
          <ChevronRight class="h-4 w-4" />
        </button>
      </div>
    </template>
  </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import {
  ArrowRight,
  ArrowUpRight,
  Check,
  Zap,
  Clapperboard,
} from 'lucide-vue-next'
import { catalogApi } from '@/api/catalog'
import { useBrandingStore } from '@/stores/branding'
import { useCartStore } from '@/stores/cart'
import CategoryIcon from '@/components/CategoryIcon.vue'
import ItemCard from '@/components/ItemCard.vue'

const router = useRouter()
const brandingStore = useBrandingStore()
const cartStore = useCartStore()

const categories = ref([])
const featuredItems = ref([])
const loading = ref(true)
const totalUnits = ref(0)
const availableUnits = ref(0)

const categoryColors = [
  'bg-[#FDCB35]',
  'bg-[#F95738] text-white',
  'bg-emerald-400',
  'bg-sky-400',
  'bg-purple-400',
  'bg-rose-400 text-white',
]

const previewItems = computed(() => featuredItems.value.slice(0, 3))

async function loadData() {
  loading.value = true
  try {
    const [catRes, itemRes] = await Promise.all([
      catalogApi.getCategories(),
      catalogApi.getItems({ per_page: 6 }),
    ])
    categories.value = catRes.data.data || []
    featuredItems.value = itemRes.data.data || []

    const allRes = await catalogApi.getItems({ per_page: 100 })
    const allItems = allRes.data.data || []
    totalUnits.value = allItems.reduce((sum, i) => sum + (i.stock_total || 0), 0)
    availableUnits.value = allItems.reduce((sum, i) => sum + (i.stock_available || 0), 0)
  } finally {
    loading.value = false
  }
}

function openBorrow(item) {
  cartStore.openModal(item)
}

function goCategory(id) {
  router.push({ name: 'catalog', query: { category_id: id } })
}

watch(
  () => cartStore.lastSubmittedAt,
  () => loadData(),
)

onMounted(loadData)
</script>

<template>
  <div class="pb-12">
    <!-- Hero (matches link.nahnustd centered Modern Retro layout) -->
    <section class="mx-auto max-w-5xl px-4 pt-12 pb-10 sm:px-6 sm:pt-20 sm:pb-14 text-center">
      <h1 class="text-4xl font-extrabold tracking-tight text-slate-900 sm:text-5xl lg:text-6xl leading-[1.1]">
        Pinjam Alat Media untuk
        <span class="mt-3 block">
          <span class="inline-block -rotate-1 rounded-2xl border-2 border-slate-900 bg-[#F95738] px-5 py-2 sm:px-8 sm:py-2.5 text-white shadow-[5px_5px_0_#111827]">
            Seluruh Kegiatanmu!
          </span>
        </span>
      </h1>

      <p class="mx-auto mt-6 max-w-2xl text-sm sm:text-base font-medium leading-relaxed text-slate-600">
        Pantau ketersediaan kamera, lensa, audio, lighting, dan stabilizer {{ brandingStore.siteName }} secara real-time. Ajukan peminjaman banyak alat sekaligus—mudah untuk tim internal maupun antar lembaga.
      </p>

      <div class="mt-8 flex flex-col sm:flex-row items-center justify-center gap-3">
        <router-link
          :to="{ name: 'catalog' }"
          class="inline-flex w-full sm:w-auto items-center justify-center gap-2 retro-btn bg-[#F95738] px-6 py-3 text-sm text-white hover:bg-[#E54628]"
        >
          <Zap class="h-4 w-4" />
          Jelajahi Katalog Alat
        </router-link>
        <router-link
          :to="{ name: 'my-loans' }"
          class="inline-flex w-full sm:w-auto items-center justify-center gap-2 retro-btn bg-[#FDCB35] px-6 py-3 text-sm text-slate-900 hover:bg-[#F3BE22]"
        >
          <ArrowUpRight class="h-4 w-4" />
          Cek Status Pinjaman
        </router-link>
      </div>

      <!-- Trust Pills -->
      <div class="mt-7 flex flex-wrap items-center justify-center gap-2.5">
        <span class="inline-flex items-center gap-1.5 retro-pill bg-white px-3.5 py-1 text-xs font-bold text-slate-800">
          <Check class="h-3.5 w-3.5 text-emerald-600" />
          Stok Real-Time
        </span>
        <span class="inline-flex items-center gap-1.5 retro-pill bg-white px-3.5 py-1 text-xs font-bold text-slate-800">
          <Check class="h-3.5 w-3.5 text-emerald-600" />
          Pinjam Multi-Alat
        </span>
        <span class="inline-flex items-center gap-1.5 retro-pill bg-white px-3.5 py-1 text-xs font-bold text-slate-800">
          <Check class="h-3.5 w-3.5 text-emerald-600" />
          Dukung Antar Lembaga
        </span>
      </div>

      <!-- Preview Window Card (matching reference screenshot) -->
      <div class="mx-auto mt-12 max-w-md retro-window text-left">
        <div class="flex items-center justify-between border-b-2 border-slate-900 bg-[#F95738] px-4 py-2.5">
          <div class="flex items-center gap-1.5">
            <span class="h-3 w-3 rounded-full border-2 border-slate-900 bg-white" />
            <span class="h-3 w-3 rounded-full border-2 border-slate-900 bg-[#FDCB35]" />
            <span class="h-3 w-3 rounded-full border-2 border-slate-900 bg-emerald-400" />
          </div>
          <span class="font-mono text-[11px] font-extrabold tracking-widest text-white uppercase">
            PREVIEW • KATALOG
          </span>
          <span class="rounded-full border-2 border-slate-900 bg-[#FDCB35] px-2.5 py-0.5 text-[10px] font-extrabold text-slate-900">
            LIVE
          </span>
        </div>

        <div class="p-6 text-center bg-white">
          <div class="mx-auto flex h-16 w-16 items-center justify-center overflow-hidden rounded-full border-2 border-slate-900 bg-[#FDCB35] shadow-[3px_3px_0_#111827]">
            <img v-if="brandingStore.logoUrl" :src="brandingStore.logoUrl" :alt="brandingStore.siteName" class="h-full w-full object-contain bg-white p-1.5" />
            <Clapperboard v-else class="h-7 w-7 text-slate-900" />
          </div>
          <h2 class="mt-3 text-lg font-extrabold text-slate-900">{{ brandingStore.siteName }}</h2>
          <span class="mt-1.5 inline-block rounded-full border-2 border-slate-900 bg-[#FDCB35] px-3 py-0.5 text-[11px] font-extrabold text-slate-900">
            {{ availableUnits }} dari {{ totalUnits }} unit tersedia
          </span>
          <p class="mt-2.5 text-xs font-medium text-slate-500">
            Pilih alat di bawah untuk melihat detail dan ajukan peminjaman.
          </p>

          <div class="mt-5 space-y-2.5 text-left">
            <router-link
              v-for="(item, idx) in previewItems"
              :key="item.id"
              :to="{ name: 'item-detail', params: { id: item.id } }"
              class="flex items-center gap-3 retro-card-sm bg-white p-2.5 hover:bg-[#F9F6EE] transition"
            >
              <div
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border-2 border-slate-900"
                :class="categoryColors[idx % categoryColors.length]"
              >
                <CategoryIcon :name="item.category?.icon || 'Box'" class="h-5 w-5" />
              </div>
              <div class="min-w-0 flex-1">
                <p class="truncate text-xs font-extrabold text-slate-900">{{ item.name }}</p>
                <p class="truncate font-mono text-[10px] font-semibold text-slate-500">{{ item.code }} · {{ item.stock_available }} tersedia</p>
              </div>
              <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full border-2 border-slate-900 bg-[#FDCB35] text-slate-900">
                <ArrowRight class="h-4 w-4" />
              </span>
            </router-link>

            <div v-if="loading" class="space-y-2.5">
              <div v-for="n in 3" :key="n" class="h-14 animate-pulse rounded-xl bg-slate-200/70" />
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Categories Grid (matches 6 retro icon cards from Screenshot 2) -->
    <section class="mx-auto max-w-6xl px-4 pt-12 sm:px-6 lg:px-8">
      <div class="text-center max-w-2xl mx-auto">
        <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900">
          Kategori Peralatan yang Tersedia
        </h2>
        <p class="mt-2 text-sm font-medium text-slate-600">
          Pilih kategori alat produksi yang dirancang rapi dan mudah ditemukan.
        </p>
      </div>

      <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <button
          v-for="(cat, idx) in categories"
          :key="cat.id"
          type="button"
          class="group flex flex-col items-start retro-card p-5 text-left transition hover:-translate-x-0.5 hover:-translate-y-0.5 hover:shadow-[7px_7px_0_#111827]"
          @click="goCategory(cat.id)"
        >
          <div
            class="flex h-12 w-12 items-center justify-center rounded-xl border-2 border-slate-900 shadow-[2px_2px_0_#111827] transition group-hover:-rotate-3"
            :class="categoryColors[idx % categoryColors.length]"
          >
            <CategoryIcon :name="cat.icon || 'Box'" class="h-6 w-6" />
          </div>
          <h3 class="mt-4 text-base font-extrabold text-slate-900">{{ cat.name }}</h3>
          <p class="mt-1 text-xs font-medium leading-relaxed text-slate-600 line-clamp-2">
            {{ cat.description || 'Peralatan siap pakai untuk mendukung produksi dan kegiatan Anda.' }}
          </p>
          <span class="mt-3 inline-flex items-center gap-1 rounded-full border-2 border-slate-900 bg-[#F9F6EE] px-2.5 py-0.5 text-[11px] font-extrabold text-slate-900">
            {{ cat.items_count }} alat
          </span>
        </button>
      </div>
    </section>

    <!-- Featured Equipment -->
    <section class="mx-auto max-w-6xl px-4 pt-16 sm:px-6 lg:px-8">
      <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
          <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900">Peralatan Unggulan</h2>
          <p class="mt-1 text-sm font-medium text-slate-600">Inventaris yang paling sering digunakan untuk kegiatan.</p>
        </div>
        <router-link :to="{ name: 'catalog' }" class="inline-flex w-fit items-center gap-1.5 retro-btn bg-[#FDCB35] px-4 py-2 text-xs text-slate-900">
          Lihat Semua
          <ArrowRight class="h-4 w-4" />
        </router-link>
      </div>

      <div v-if="loading" class="mt-7 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        <div v-for="n in 6" :key="n" class="h-80 animate-pulse rounded-2xl border-2 border-slate-900 bg-white/60" />
      </div>

      <div v-else class="mt-7 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        <ItemCard
          v-for="item in featuredItems"
          :key="item.id"
          :item="item"
          @borrow="openBorrow"
        />
      </div>
    </section>

    <!-- 3-Step Workflow (matches "Cara Kerja yang Sangat Praktis" from Screenshot 2) -->
    <section class="mx-auto max-w-5xl px-4 pt-16 sm:px-6 lg:px-8">
      <div class="text-center max-w-2xl mx-auto">
        <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900">
          Cara Kerja yang Sangat Praktis
        </h2>
        <p class="mt-2 text-sm font-medium text-slate-600">
          Hanya 3 langkah mudah untuk meminjam peralatan di {{ brandingStore.siteName }}.
        </p>
      </div>

      <div class="mt-8 grid gap-5 md:grid-cols-3">
        <div class="retro-card p-6">
          <div class="flex h-10 w-10 items-center justify-center rounded-xl border-2 border-slate-900 bg-[#F95738] text-base font-extrabold text-white shadow-[2px_2px_0_#111827]">
            1
          </div>
          <h3 class="mt-4 text-base font-extrabold text-slate-900">Pilih Alat & Keranjang</h3>
          <p class="mt-1.5 text-xs font-medium leading-relaxed text-slate-600">
            Jelajahi katalog, cek stok, lalu masukkan satu atau beberapa alat sekaligus ke keranjang pinjam.
          </p>
        </div>

        <div class="retro-card p-6">
          <div class="flex h-10 w-10 items-center justify-center rounded-xl border-2 border-slate-900 bg-[#FDCB35] text-base font-extrabold text-slate-900 shadow-[2px_2px_0_#111827]">
            2
          </div>
          <h3 class="mt-4 text-base font-extrabold text-slate-900">Ajukan Peminjaman</h3>
          <p class="mt-1.5 text-xs font-medium leading-relaxed text-slate-600">
            Tentukan tanggal pinjam & kembali. Untuk lembaga luar, cukup unggah surat permohonan peminjaman.
          </p>
        </div>

        <div class="retro-card p-6">
          <div class="flex h-10 w-10 items-center justify-center rounded-xl border-2 border-slate-900 bg-emerald-400 text-base font-extrabold text-slate-900 shadow-[2px_2px_0_#111827]">
            3
          </div>
          <h3 class="mt-4 text-base font-extrabold text-slate-900">Ambil & Kembalikan</h3>
          <p class="mt-1.5 text-xs font-medium leading-relaxed text-slate-600">
            Setelah disetujui admin, ambil alat di ruang inventaris dan kembalikan sesuai jadwal yang disepakati.
          </p>
        </div>
      </div>
    </section>
  </div>
</template>

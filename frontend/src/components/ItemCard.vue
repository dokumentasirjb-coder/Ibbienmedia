<script setup>
import { computed } from 'vue'
import { MapPin, ArrowUpRight, Layers, ShoppingBag, Check } from 'lucide-vue-next'
import { useCartStore } from '@/stores/cart'
import { useToastStore } from '@/stores/toast'
import CategoryIcon from './CategoryIcon.vue'
import StatusBadge from './StatusBadge.vue'

const props = defineProps({
  item: {
    type: Object,
    required: true,
  },
})

defineEmits(['borrow'])

const cartStore = useCartStore()
const toast = useToastStore()

const canBorrow = computed(
  () => props.item.stock_available > 0 && props.item.condition !== 'maintenance',
)

const inCart = computed(() => cartStore.hasItem(props.item.id))

const tilePalette = ['bg-[#FDCB35]', 'bg-[#F95738]', 'bg-emerald-400', 'bg-sky-400', 'bg-purple-400', 'bg-rose-400']
const tileColor = computed(() => tilePalette[(props.item.category_id || props.item.id || 0) % tilePalette.length])

function toggleCart() {
  if (inCart.value) {
    cartStore.openModal()
  } else {
    cartStore.addItem(props.item, 1)
    toast.success(`${props.item.name} ditambahkan ke keranjang pinjam.`)
  }
}
</script>

<template>
  <article class="group flex flex-col overflow-hidden retro-card transition-all duration-150 hover:-translate-x-0.5 hover:-translate-y-0.5 hover:shadow-[7px_7px_0_#111827]">
    <router-link :to="{ name: 'item-detail', params: { id: item.id } }" class="relative block aspect-[16/10] overflow-hidden border-b-2 border-slate-900 bg-[#F9F6EE]">
      <img
        v-if="item.image_url"
        :src="item.image_url"
        :alt="item.name"
        class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105"
      />
      <div
        v-else
        class="flex h-full w-full flex-col items-center justify-center bg-[#F9F6EE]"
      >
        <div
          class="flex h-16 w-16 items-center justify-center rounded-2xl border-2 border-slate-900 shadow-[3px_3px_0_#111827] transition-transform duration-200 group-hover:-rotate-3"
          :class="tileColor"
        >
          <CategoryIcon :name="item.category?.icon || 'Box'" class="h-8 w-8 text-slate-900" />
        </div>
        <span class="mt-3 rounded-md border-2 border-slate-900 bg-white px-2 py-0.5 font-mono text-[10px] font-extrabold tracking-widest text-slate-800 uppercase">{{ item.code }}</span>
      </div>

      <div class="absolute left-3 top-3">
        <span class="rounded-full border-2 border-slate-900 bg-white px-2.5 py-0.5 text-[10px] font-extrabold text-slate-900 shadow-[2px_2px_0_#111827]">
          {{ item.category?.name || 'Umum' }}
        </span>
      </div>

      <div class="absolute right-3 top-3">
        <span
          class="rounded-full border-2 border-slate-900 px-2.5 py-0.5 text-[10px] font-extrabold shadow-[2px_2px_0_#111827]"
          :class="canBorrow ? 'bg-emerald-300 text-slate-900' : 'bg-slate-900 text-white'"
        >
          {{ canBorrow ? `${item.stock_available} tersedia` : item.condition === 'maintenance' ? 'Perawatan' : 'Habis' }}
        </span>
      </div>
    </router-link>

    <div class="flex flex-1 flex-col p-4">
      <div>
        <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#F95738]">{{ item.brand || 'Ibbien Media' }}</p>
        <router-link :to="{ name: 'item-detail', params: { id: item.id } }">
          <h3 class="mt-0.5 text-base font-extrabold leading-snug text-slate-900 group-hover:text-[#F95738] transition-colors line-clamp-2">
            {{ item.name }}
          </h3>
        </router-link>
      </div>

      <p class="mt-2 line-clamp-2 text-xs leading-relaxed font-medium text-slate-600">
        {{ item.description || 'Peralatan siap pakai untuk kebutuhan produksi dan kegiatan.' }}
      </p>

      <div class="mt-3.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs font-bold text-slate-600">
        <span class="inline-flex items-center gap-1">
          <Layers class="h-3.5 w-3.5 text-slate-900" />
          {{ item.stock_available }}/{{ item.stock_total }} unit
        </span>
        <span v-if="item.location" class="inline-flex items-center gap-1 truncate">
          <MapPin class="h-3.5 w-3.5 shrink-0 text-slate-900" />
          <span class="truncate">{{ item.location }}</span>
        </span>
      </div>

      <div class="mt-auto border-t-2 border-slate-900/10 pt-3.5 mt-4 flex items-center justify-between gap-2">
        <StatusBadge :status="item.condition" type="condition" />

        <div class="flex items-center gap-1.5">
          <router-link
            :to="{ name: 'item-detail', params: { id: item.id } }"
            class="inline-flex items-center gap-0.5 rounded-lg px-2 py-1.5 text-xs font-extrabold text-slate-700 hover:text-[#F95738] transition"
          >
            Detail
            <ArrowUpRight class="h-3.5 w-3.5" />
          </router-link>
          <button
            v-if="canBorrow"
            type="button"
            class="inline-flex items-center justify-center retro-btn px-2 py-1.5 text-xs"
            :class="inCart ? 'bg-emerald-300 text-slate-900' : 'bg-[#FDCB35] text-slate-900'"
            :title="inCart ? 'Lihat di keranjang' : 'Tambah ke keranjang'"
            @click="toggleCart"
          >
            <Check v-if="inCart" class="h-3.5 w-3.5" />
            <ShoppingBag v-else class="h-3.5 w-3.5" />
          </button>
          <button
            type="button"
            :disabled="!canBorrow"
            class="retro-btn px-3 py-1.5 text-xs"
            :class="canBorrow ? 'bg-[#F95738] text-white hover:bg-[#E54628]' : 'bg-slate-200 text-slate-500'"
            @click="$emit('borrow', item)"
          >
            Pinjam
          </button>
        </div>
      </div>
    </div>
  </article>
</template>

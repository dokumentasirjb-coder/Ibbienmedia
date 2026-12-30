<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import {
  ArrowLeft,
  MapPin,
  Layers,
  Tag,
  Calendar,
  AlertCircle,
  CheckCircle2,
  ShoppingBag,
  Building2,
  Upload,
  FileText,
} from 'lucide-vue-next'
import { catalogApi } from '@/api/catalog'
import { loansApi } from '@/api/loans'
import { useAuthStore } from '@/stores/auth'
import { useCartStore } from '@/stores/cart'
import { useToastStore } from '@/stores/toast'
import { addDaysInput, extractErrorMessage, todayInput } from '@/utils/format'
import CategoryIcon from '@/components/CategoryIcon.vue'
import StatusBadge from '@/components/StatusBadge.vue'

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()
const cartStore = useCartStore()
const toast = useToastStore()

const item = ref(null)
const loading = ref(true)
const submitting = ref(false)
const errorMsg = ref('')
const letterFile = ref(null)

const form = reactive({
  quantity: 1,
  borrow_date: todayInput(),
  due_date: addDaysInput(2),
  purpose: '',
  notes: '',
  borrower_type: 'internal',
  institution_name: '',
})

const canBorrow = computed(
  () => item.value && item.value.stock_available > 0 && item.value.condition !== 'maintenance',
)

const specsEntries = computed(() => {
  if (!item.value?.specifications || typeof item.value.specifications !== 'object') return []
  return Object.entries(item.value.specifications)
})

async function loadItem() {
  loading.value = true
  try {
    const { data } = await catalogApi.getItem(route.params.id)
    item.value = data.data
  } catch {
    toast.error('Alat tidak ditemukan.')
    router.push({ name: 'catalog' })
  } finally {
    loading.value = false
  }
}

function addToCart() {
  if (!item.value) return
  cartStore.addItem(item.value, form.quantity)
  toast.success(`${item.value.name} (${form.quantity} unit) ditambahkan ke keranjang.`)
}

function onLetterChange(event) {
  const file = event.target.files?.[0]
  if (file) letterFile.value = file
}

async function submitLoan() {
  if (!authStore.isAuthenticated) {
    router.push({ name: 'login', query: { redirect: route.fullPath } })
    return
  }

  if (form.borrower_type === 'external') {
    if (!form.institution_name.trim()) {
      errorMsg.value = 'Nama lembaga / instansi wajib diisi.'
      return
    }
    if (!letterFile.value) {
      errorMsg.value = 'Surat permohonan peminjaman wajib diunggah untuk lembaga luar.'
      return
    }
  }

  submitting.value = true
  errorMsg.value = ''
  try {
    const fd = new FormData()
    fd.append('items', JSON.stringify([{ item_id: item.value.id, quantity: form.quantity }]))
    fd.append('borrow_date', form.borrow_date)
    fd.append('due_date', form.due_date)
    fd.append('purpose', form.purpose.trim())
    if (form.notes.trim()) fd.append('notes', form.notes.trim())
    fd.append('borrower_type', form.borrower_type)
    if (form.borrower_type === 'external') {
      fd.append('institution_name', form.institution_name.trim())
      fd.append('letter', letterFile.value)
    }

    const { data } = await loansApi.createLoan(fd)
    toast.success(`Pengajuan ${data.data.loan_code} berhasil dikirim!`)
    router.push({ name: 'my-loans' })
  } catch (err) {
    errorMsg.value = extractErrorMessage(err)
  } finally {
    submitting.value = false
  }
}

onMounted(loadItem)
</script>

<template>
  <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
    <router-link :to="{ name: 'catalog' }" class="inline-flex items-center gap-1.5 retro-btn bg-white px-3.5 py-1.5 text-xs text-slate-900">
      <ArrowLeft class="h-4 w-4" />
      Kembali ke Katalog
    </router-link>

    <div v-if="loading" class="mt-6 grid gap-8 lg:grid-cols-12">
      <div class="lg:col-span-7 h-96 animate-pulse rounded-3xl border-2 border-slate-900 bg-white/60" />
      <div class="lg:col-span-5 h-96 animate-pulse rounded-3xl border-2 border-slate-900 bg-white/60" />
    </div>

    <div v-else-if="item" class="mt-6 grid gap-7 lg:grid-cols-12">
      <div class="lg:col-span-7 space-y-6">
        <div class="retro-card overflow-hidden">
          <div class="relative aspect-[16/10] border-b-2 border-slate-900 bg-[#F9F6EE]">
            <img v-if="item.image_url" :src="item.image_url" :alt="item.name" class="h-full w-full object-cover" />
            <div v-else class="flex h-full w-full flex-col items-center justify-center">
              <div class="flex h-20 w-20 items-center justify-center rounded-3xl border-2 border-slate-900 bg-[#FDCB35] shadow-[4px_4px_0_#111827]">
                <CategoryIcon :name="item.category?.icon || 'Box'" class="h-10 w-10 text-slate-900" />
              </div>
              <span class="mt-4 rounded-lg border-2 border-slate-900 bg-white px-3 py-1 font-mono text-xs font-extrabold tracking-widest text-slate-900">{{ item.code }}</span>
            </div>
          </div>

          <div class="p-5 sm:p-8">
            <div class="flex flex-wrap items-center gap-2">
              <span class="inline-flex items-center gap-1 rounded-full border-2 border-slate-900 bg-[#FDCB35] px-3 py-0.5 text-xs font-extrabold text-slate-900">
                <Tag class="h-3.5 w-3.5" />
                {{ item.category?.name }}
              </span>
              <StatusBadge :status="item.condition" type="condition" />
              <span class="ml-auto font-mono text-xs font-extrabold text-slate-600">{{ item.code }}</span>
            </div>

            <p class="mt-4 text-xs font-extrabold uppercase tracking-wider text-[#F95738]">{{ item.brand || 'Ibbien Media' }}</p>
            <h1 class="mt-1 text-2xl sm:text-3xl font-extrabold text-slate-900">{{ item.name }}</h1>

            <p class="mt-4 text-sm sm:text-base font-medium leading-relaxed text-slate-600">
              {{ item.description || 'Belum ada deskripsi detail untuk peralatan ini.' }}
            </p>

            <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div class="flex items-center gap-3 retro-card-sm bg-[#F9F6EE] p-3.5">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border-2 border-slate-900 bg-emerald-300 text-slate-900">
                  <Layers class="h-5 w-5" />
                </div>
                <div>
                  <p class="text-[11px] font-bold text-slate-500 uppercase">Ketersediaan</p>
                  <p class="text-sm font-extrabold text-slate-900">{{ item.stock_available }} / {{ item.stock_total }} unit</p>
                </div>
              </div>
              <div class="flex items-center gap-3 retro-card-sm bg-[#F9F6EE] p-3.5">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border-2 border-slate-900 bg-sky-300 text-slate-900">
                  <MapPin class="h-5 w-5" />
                </div>
                <div>
                  <p class="text-[11px] font-bold text-slate-500 uppercase">Lokasi Simpan</p>
                  <p class="text-sm font-extrabold text-slate-900">{{ item.location || 'Ruang Inventaris' }}</p>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div v-if="specsEntries.length" class="retro-card p-5 sm:p-8">
          <h2 class="text-lg font-extrabold text-slate-900">Spesifikasi Teknis</h2>
          <dl class="mt-4 divide-y-2 divide-slate-900/10">
            <div v-for="[key, val] in specsEntries" :key="key" class="flex flex-col sm:flex-row sm:justify-between py-3 gap-1">
              <dt class="text-sm font-bold text-slate-500">{{ key }}</dt>
              <dd class="text-sm font-extrabold text-slate-900">{{ val }}</dd>
            </div>
          </dl>
        </div>
      </div>

      <div class="lg:col-span-5">
        <div class="sticky top-24 retro-window">
          <div class="flex items-center justify-between border-b-2 border-slate-900 bg-[#F95738] px-5 py-3">
            <div class="flex items-center gap-1.5">
              <span class="h-2.5 w-2.5 rounded-full border-2 border-slate-900 bg-white" />
              <span class="h-2.5 w-2.5 rounded-full border-2 border-slate-900 bg-[#FDCB35]" />
              <span class="h-2.5 w-2.5 rounded-full border-2 border-slate-900 bg-emerald-400" />
            </div>
            <span class="font-mono text-[11px] font-extrabold tracking-widest text-white uppercase">PENGAJUAN</span>
            <CheckCircle2 v-if="canBorrow" class="h-4 w-4 text-emerald-300" />
            <AlertCircle v-else class="h-4 w-4 text-white" />
          </div>

          <div class="p-5 sm:p-6 space-y-5 bg-white">
            <div>
              <h2 class="text-lg font-extrabold text-slate-900">Ajukan Peminjaman</h2>
              <p class="text-xs font-medium text-slate-500 mt-0.5">Pinjam langsung atau gabungkan dengan alat lain.</p>
            </div>

            <div v-if="!canBorrow" class="rounded-xl border-2 border-slate-900 bg-rose-100 p-4 text-xs font-bold text-rose-800">
              {{ item.condition === 'maintenance' ? 'Alat sedang dalam perawatan sehingga sementara tidak dapat dipinjam.' : 'Stok alat ini sedang habis dipinjam.' }}
            </div>

            <template v-else>
              <button type="button" class="flex w-full items-center justify-center gap-2 retro-btn bg-[#FDCB35] py-2.5 text-xs sm:text-sm text-slate-900" @click="addToCart">
                <ShoppingBag class="h-4 w-4" />
                Tambah ke Keranjang (Multi-Alat)
              </button>

              <div v-if="!authStore.isAuthenticated" class="space-y-3 pt-3 border-t-2 border-slate-900/10">
                <div class="rounded-xl border-2 border-slate-900 bg-[#F9F6EE] p-3.5 text-xs font-bold text-slate-800">
                  Masuk atau daftar akun terlebih dahulu untuk mengirim pengajuan.
                </div>
                <router-link :to="{ name: 'login', query: { redirect: route.fullPath } }" class="block w-full retro-btn bg-[#F95738] py-2.5 text-center text-sm text-white">
                  Masuk untuk Meminjam
                </router-link>
              </div>

              <form v-else class="space-y-4 pt-3 border-t-2 border-slate-900/10" @submit.prevent="submitLoan">
                <div v-if="errorMsg" class="flex items-start gap-2 rounded-xl border-2 border-slate-900 bg-rose-100 p-3 text-xs font-bold text-rose-800">
                  <AlertCircle class="h-4 w-4 shrink-0 mt-0.5" />
                  <p>{{ errorMsg }}</p>
                </div>

                <div>
                  <label class="mb-1.5 block text-[11px] font-extrabold uppercase tracking-wider text-slate-900">Jumlah Unit (maks. {{ item.stock_available }})</label>
                  <input v-model.number="form.quantity" type="number" min="1" :max="item.stock_available" required class="w-full retro-input px-3.5 py-2 text-sm font-bold" />
                </div>

                <div>
                  <label class="mb-1.5 block text-[11px] font-extrabold uppercase tracking-wider text-slate-900">Jenis Peminjam</label>
                  <div class="grid grid-cols-2 gap-2">
                    <button type="button" class="retro-btn py-2 text-xs" :class="form.borrower_type === 'internal' ? 'bg-slate-900 text-white' : 'bg-white text-slate-700'" @click="form.borrower_type = 'internal'">Internal</button>
                    <button type="button" class="retro-btn py-2 text-xs" :class="form.borrower_type === 'external' ? 'bg-[#FDCB35] text-slate-900' : 'bg-white text-slate-700'" @click="form.borrower_type = 'external'">Lembaga Luar</button>
                  </div>
                </div>

                <div v-if="form.borrower_type === 'external'" class="space-y-3 rounded-xl border-2 border-slate-900 bg-[#FDCB35]/20 p-3.5">
                  <div>
                    <label class="mb-1 block text-[11px] font-extrabold uppercase text-slate-900">
                      <span class="inline-flex items-center gap-1"><Building2 class="h-3.5 w-3.5" /> Nama Lembaga *</span>
                    </label>
                    <input v-model="form.institution_name" type="text" required placeholder="Nama instansi / organisasi" class="w-full retro-input px-3 py-2 text-sm font-medium" />
                  </div>
                  <div>
                    <label class="mb-1 block text-[11px] font-extrabold uppercase text-slate-900">Surat Pinjam (PDF/JPG/PNG) *</label>
                    <div v-if="letterFile" class="flex items-center justify-between gap-2 rounded-xl border-2 border-slate-900 bg-white px-3 py-2 text-xs">
                      <span class="inline-flex items-center gap-1.5 truncate font-bold text-slate-900">
                        <FileText class="h-4 w-4 shrink-0 text-[#F95738]" />
                        <span class="truncate">{{ letterFile.name }}</span>
                      </span>
                      <button type="button" class="text-[#F95738] font-extrabold shrink-0" @click="letterFile = null">Ganti</button>
                    </div>
                    <label v-else class="flex cursor-pointer items-center justify-center gap-2 rounded-xl border-2 border-dashed border-slate-900 bg-white px-3 py-3 text-xs font-extrabold text-slate-900 hover:bg-[#F9F6EE]">
                      <Upload class="h-4 w-4 text-[#F95738]" />
                      Unggah Surat Pinjam
                      <input type="file" accept=".pdf,.jpg,.jpeg,.png" class="hidden" @change="onLetterChange" />
                    </label>
                  </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                  <div>
                    <label class="mb-1.5 block text-[11px] font-extrabold uppercase text-slate-900">
                      <span class="inline-flex items-center gap-1"><Calendar class="h-3.5 w-3.5" /> Tgl Pinjam</span>
                    </label>
                    <input v-model="form.borrow_date" type="date" required class="w-full retro-input px-3 py-2 text-sm font-semibold" />
                  </div>
                  <div>
                    <label class="mb-1.5 block text-[11px] font-extrabold uppercase text-slate-900">
                      <span class="inline-flex items-center gap-1"><Calendar class="h-3.5 w-3.5" /> Tgl Kembali</span>
                    </label>
                    <input v-model="form.due_date" type="date" :min="form.borrow_date" required class="w-full retro-input px-3 py-2 text-sm font-semibold" />
                  </div>
                </div>

                <div>
                  <label class="mb-1.5 block text-[11px] font-extrabold uppercase text-slate-900">Keperluan / Kegiatan *</label>
                  <input v-model="form.purpose" type="text" required maxlength="255" placeholder="Contoh: Liputan Acara Kampus" class="w-full retro-input px-3.5 py-2 text-sm font-medium" />
                </div>

                <div>
                  <label class="mb-1.5 block text-[11px] font-extrabold uppercase text-slate-900">Catatan Tambahan</label>
                  <textarea v-model="form.notes" rows="2" maxlength="1000" placeholder="Tambahkan kebutuhan aksesoris..." class="w-full retro-input px-3.5 py-2 text-sm font-medium" />
                </div>

                <button type="submit" :disabled="submitting" class="w-full retro-btn bg-[#F95738] py-3 text-sm text-white hover:bg-[#E54628]">
                  {{ submitting ? 'Mengirim Pengajuan...' : 'Ajukan Peminjaman Sekarang' }}
                </button>
              </form>
            </template>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

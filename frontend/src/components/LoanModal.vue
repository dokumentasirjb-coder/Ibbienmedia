<script setup>
import { computed, reactive, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import {
  X,
  Calendar,
  Package,
  AlertCircle,
  Plus,
  Minus,
  Trash2,
  Upload,
  FileText,
  Building2,
} from 'lucide-vue-next'
import { catalogApi } from '@/api/catalog'
import { loansApi } from '@/api/loans'
import { useAuthStore } from '@/stores/auth'
import { useCartStore } from '@/stores/cart'
import { useToastStore } from '@/stores/toast'
import { addDaysInput, extractErrorMessage, todayInput } from '@/utils/format'

const props = defineProps({
  open: {
    type: Boolean,
    default: false,
  },
  item: {
    type: Object,
    default: null,
  },
})

const emit = defineEmits(['close', 'success'])

const router = useRouter()
const authStore = useAuthStore()
const cartStore = useCartStore()
const toast = useToastStore()

const submitting = ref(false)
const errorMsg = ref('')
const availableCatalog = ref([])
const pickerItemId = ref('')
const letterFile = ref(null)

const form = reactive({
  borrow_date: todayInput(),
  due_date: addDaysInput(2),
  purpose: '',
  notes: '',
  borrower_type: 'internal',
  institution_name: '',
})

const addableItems = computed(() =>
  availableCatalog.value.filter(
    (c) => !cartStore.hasItem(c.id) && c.stock_available > 0 && c.condition !== 'maintenance',
  ),
)

async function fetchAvailableItems() {
  try {
    const { data } = await catalogApi.getItems({ available_only: 1, per_page: 100 })
    availableCatalog.value = data.data || []
  } catch {
    availableCatalog.value = []
  }
}

watch(
  () => props.open,
  (isOpen) => {
    if (isOpen) {
      if (props.item) {
        cartStore.addItem(props.item, 1)
      }
      form.borrow_date = todayInput()
      form.due_date = addDaysInput(2)
      form.purpose = ''
      form.notes = ''
      form.borrower_type = 'internal'
      form.institution_name = ''
      letterFile.value = null
      pickerItemId.value = ''
      errorMsg.value = ''
      fetchAvailableItems()
    }
  },
)

function addSelectedCatalogItem() {
  const found = availableCatalog.value.find((i) => i.id === Number(pickerItemId.value))
  if (found) {
    cartStore.addItem(found, 1)
    pickerItemId.value = ''
  }
}

function onLetterChange(event) {
  const file = event.target.files?.[0]
  if (!file) return
  letterFile.value = file
}

async function handleSubmit() {
  if (!authStore.isAuthenticated) {
    emit('close')
    router.push({ name: 'login', query: { redirect: router.currentRoute.value.fullPath } })
    return
  }

  if (cartStore.items.length === 0) {
    errorMsg.value = 'Pilih minimal satu alat untuk dipinjam.'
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
    fd.append(
      'items',
      JSON.stringify(
        cartStore.items.map((entry) => ({
          item_id: entry.item.id,
          quantity: entry.quantity,
        })),
      ),
    )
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
    toast.success(`Pengajuan ${data.data.loan_code} berhasil dibuat!`)
    cartStore.clear()
    cartStore.markSubmitted()
    emit('success', data.data)
    emit('close')
  } catch (err) {
    errorMsg.value = extractErrorMessage(err)
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <Transition name="fade">
    <div
      v-if="open"
      class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-950/55 p-0 sm:p-4 backdrop-blur-[1px]"
      @click.self="$emit('close')"
    >
      <div class="flex max-h-[92vh] w-full max-w-xl flex-col retro-window rounded-b-none sm:rounded-b-3xl">
        <!-- Retro Coral Window Header -->
        <div class="flex shrink-0 items-center justify-between border-b-2 border-slate-900 bg-[#F95738] px-4 sm:px-5 py-3">
          <div class="flex items-center gap-1.5">
            <span class="h-3 w-3 rounded-full border-2 border-slate-900 bg-white" />
            <span class="h-3 w-3 rounded-full border-2 border-slate-900 bg-[#FDCB35]" />
            <span class="h-3 w-3 rounded-full border-2 border-slate-900 bg-emerald-400" />
          </div>
          <span class="font-mono text-xs font-extrabold tracking-widest text-white uppercase">
            FORM • PINJAM ALAT
          </span>
          <button
            type="button"
            class="rounded-lg border-2 border-slate-900 bg-white p-1 text-slate-900 hover:bg-[#FDCB35] transition"
            @click="$emit('close')"
          >
            <X class="h-4 w-4" />
          </button>
        </div>

        <!-- Scrollable Form Body -->
        <form id="loan-modal-form" class="flex-1 overflow-y-auto px-5 sm:px-6 py-5 space-y-5 bg-white" @submit.prevent="handleSubmit">
          <div>
            <h2 class="text-xl font-extrabold text-slate-900">Ajukan Peminjaman</h2>
            <p class="text-xs font-semibold text-slate-500 mt-0.5">
              {{ cartStore.itemCount }} jenis alat · {{ cartStore.totalUnits }} total unit dipilih
            </p>
          </div>

          <div v-if="!authStore.isAuthenticated" class="flex items-start gap-2.5 rounded-xl border-2 border-slate-900 bg-[#FDCB35]/40 p-3 text-xs font-bold text-slate-900">
            <AlertCircle class="h-4 w-4 shrink-0 mt-0.5" />
            <p>Anda perlu masuk terlebih dahulu untuk mengirim pengajuan peminjaman.</p>
          </div>

          <div v-if="errorMsg" class="flex items-start gap-2.5 rounded-xl border-2 border-slate-900 bg-rose-100 p-3 text-xs font-bold text-rose-800">
            <AlertCircle class="h-4 w-4 shrink-0 mt-0.5" />
            <p>{{ errorMsg }}</p>
          </div>

          <!-- Selected Items List -->
          <div class="space-y-2.5">
            <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-900">
              Daftar Alat yang Dipinjam
            </label>

            <div v-if="cartStore.items.length === 0" class="rounded-xl border-2 border-dashed border-slate-400 bg-[#F9F6EE] p-4 text-center text-xs font-bold text-slate-600">
              Belum ada alat dipilih. Gunakan pilihan di bawah untuk menambah alat.
            </div>

            <div
              v-for="entry in cartStore.items"
              :key="entry.item.id"
              class="flex items-center gap-3 retro-card-sm bg-[#F9F6EE] p-3"
            >
              <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border-2 border-slate-900 bg-[#FDCB35] text-slate-900">
                <Package class="h-5 w-5" />
              </div>
              <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-extrabold text-slate-900">{{ entry.item.name }}</p>
                <p class="text-[11px] font-bold text-slate-500">
                  {{ entry.item.code }} · Tersedia {{ entry.item.stock_available }}
                </p>
              </div>
              <div class="flex items-center gap-1 shrink-0">
                <button
                  type="button"
                  class="flex h-7 w-7 items-center justify-center rounded-lg border-2 border-slate-900 bg-white text-slate-900 hover:bg-[#FDCB35]"
                  @click="cartStore.updateQuantity(entry.item.id, entry.quantity - 1)"
                >
                  <Minus class="h-3.5 w-3.5" />
                </button>
                <span class="w-7 text-center text-sm font-extrabold text-slate-900">{{ entry.quantity }}</span>
                <button
                  type="button"
                  class="flex h-7 w-7 items-center justify-center rounded-lg border-2 border-slate-900 bg-white text-slate-900 hover:bg-[#FDCB35]"
                  @click="cartStore.updateQuantity(entry.item.id, entry.quantity + 1)"
                >
                  <Plus class="h-3.5 w-3.5" />
                </button>
                <button
                  type="button"
                  class="ml-1 flex h-7 w-7 items-center justify-center rounded-lg border-2 border-slate-900 bg-rose-100 text-rose-700 hover:bg-rose-200"
                  @click="cartStore.removeItem(entry.item.id)"
                >
                  <Trash2 class="h-3.5 w-3.5" />
                </button>
              </div>
            </div>

            <!-- Quick Add Another Item -->
            <div v-if="addableItems.length > 0" class="flex gap-2 pt-1">
              <select
                v-model="pickerItemId"
                class="min-w-0 flex-1 retro-input px-3 py-2 text-xs sm:text-sm font-semibold"
              >
                <option value="">+ Tambah alat lain ke pengajuan ini...</option>
                <option v-for="c in addableItems" :key="c.id" :value="c.id">
                  {{ c.name }} ({{ c.stock_available }} tersedia)
                </option>
              </select>
              <button
                type="button"
                :disabled="!pickerItemId"
                class="shrink-0 retro-btn bg-[#FDCB35] px-4 py-2 text-xs text-slate-900"
                @click="addSelectedCatalogItem"
              >
                Tambah
              </button>
            </div>
          </div>

          <!-- Borrower Type -->
          <div class="space-y-3">
            <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-900">
              Jenis Peminjam
            </label>
            <div class="grid grid-cols-2 gap-2.5">
              <button
                type="button"
                class="retro-btn py-2 text-xs sm:text-sm"
                :class="form.borrower_type === 'internal' ? 'bg-slate-900 text-white' : 'bg-white text-slate-700'"
                @click="form.borrower_type = 'internal'"
              >
                Internal
              </button>
              <button
                type="button"
                class="retro-btn py-2 text-xs sm:text-sm"
                :class="form.borrower_type === 'external' ? 'bg-[#FDCB35] text-slate-900' : 'bg-white text-slate-700'"
                @click="form.borrower_type = 'external'"
              >
                Lembaga Luar
              </button>
            </div>

            <div v-if="form.borrower_type === 'external'" class="space-y-3 rounded-2xl border-2 border-slate-900 bg-[#FDCB35]/20 p-4">
              <div>
                <label class="mb-1.5 block text-[11px] font-extrabold uppercase tracking-wider text-slate-900">
                  <span class="inline-flex items-center gap-1"><Building2 class="h-3.5 w-3.5" /> Nama Lembaga / Instansi *</span>
                </label>
                <input
                  v-model="form.institution_name"
                  type="text"
                  required
                  placeholder="Contoh: BEM Fakultas Teknik"
                  class="w-full retro-input px-3.5 py-2 text-sm font-medium"
                />
              </div>

              <div>
                <label class="mb-1.5 block text-[11px] font-extrabold uppercase tracking-wider text-slate-900">
                  Surat Permohonan Peminjaman (PDF/JPG/PNG, maks. 5 MB) *
                </label>
                <div v-if="letterFile" class="flex items-center justify-between gap-2 rounded-xl border-2 border-slate-900 bg-white px-3 py-2.5 text-xs">
                  <span class="inline-flex items-center gap-2 truncate font-bold text-slate-900">
                    <FileText class="h-4 w-4 shrink-0 text-[#F95738]" />
                    <span class="truncate">{{ letterFile.name }}</span>
                  </span>
                  <button type="button" class="text-[#F95738] hover:underline font-extrabold shrink-0" @click="letterFile = null">
                    Ganti
                  </button>
                </div>
                <label v-else class="flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-slate-900 bg-white px-4 py-4 text-center hover:bg-[#F9F6EE] transition">
                  <Upload class="h-5 w-5 text-[#F95738]" />
                  <span class="mt-1.5 text-xs font-extrabold text-slate-900">Klik untuk unggah surat pinjam</span>
                  <span class="text-[11px] font-medium text-slate-500">PDF, JPG, atau PNG (maks. 5 MB)</span>
                  <input type="file" accept=".pdf,.jpg,.jpeg,.png" class="hidden" @change="onLetterChange" />
                </label>
              </div>
            </div>
          </div>

          <!-- Dates -->
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
            <div>
              <label class="mb-1.5 block text-[11px] font-extrabold uppercase tracking-wider text-slate-900">
                <span class="inline-flex items-center gap-1"><Calendar class="h-3.5 w-3.5" /> Tgl Pinjam *</span>
              </label>
              <input v-model="form.borrow_date" type="date" required class="w-full retro-input px-3 py-2 text-sm font-semibold" />
            </div>
            <div>
              <label class="mb-1.5 block text-[11px] font-extrabold uppercase tracking-wider text-slate-900">
                <span class="inline-flex items-center gap-1"><Calendar class="h-3.5 w-3.5" /> Tgl Kembali *</span>
              </label>
              <input v-model="form.due_date" type="date" :min="form.borrow_date" required class="w-full retro-input px-3 py-2 text-sm font-semibold" />
            </div>
          </div>

          <div>
            <label class="mb-1.5 block text-[11px] font-extrabold uppercase tracking-wider text-slate-900">Keperluan / Kegiatan *</label>
            <input
              v-model="form.purpose"
              type="text"
              required
              maxlength="255"
              placeholder="Contoh: Liputan Seminar Tahunan"
              class="w-full retro-input px-3.5 py-2 text-sm font-medium"
            />
          </div>

          <div>
            <label class="mb-1.5 block text-[11px] font-extrabold uppercase tracking-wider text-slate-900">Catatan Tambahan (Opsional)</label>
            <textarea
              v-model="form.notes"
              rows="2"
              maxlength="1000"
              placeholder="Contoh: Butuh baterai cadangan atau tas kamera."
              class="w-full retro-input px-3.5 py-2 text-sm font-medium"
            />
          </div>
        </form>

        <!-- Sticky Footer -->
        <div class="flex shrink-0 items-center justify-end gap-2.5 border-t-2 border-slate-900 bg-[#F9F6EE] px-5 sm:px-6 py-3.5">
          <button type="button" class="retro-btn bg-white px-4 py-2 text-sm text-slate-900" @click="$emit('close')">
            Batal
          </button>
          <button type="submit" form="loan-modal-form" :disabled="submitting" class="retro-btn bg-[#F95738] px-5 py-2 text-sm text-white hover:bg-[#E54628]">
            {{ !authStore.isAuthenticated ? 'Masuk untuk Meminjam' : submitting ? 'Mengirim...' : 'Kirim Pengajuan' }}
          </button>
        </div>
      </div>
    </div>
  </Transition>
</template>

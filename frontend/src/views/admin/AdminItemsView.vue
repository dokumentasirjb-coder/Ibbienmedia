<script setup>
import { onMounted, reactive, ref, watch } from 'vue'
import { Plus, Search, Pencil, Trash2, X, AlertCircle, MapPin, Layers } from 'lucide-vue-next'
import { adminApi } from '@/api/admin'
import { useDialogStore } from '@/stores/dialog'
import { useToastStore } from '@/stores/toast'
import { extractErrorMessage } from '@/utils/format'
import StatusBadge from '@/components/StatusBadge.vue'

const dialog = useDialogStore()
const toast = useToastStore()

const items = ref([])
const categories = ref([])
const loading = ref(true)
const search = ref('')
const categoryFilter = ref('')

const modalOpen = ref(false)
const editingId = ref(null)
const saving = ref(false)
const errorMsg = ref('')
const imageFile = ref(null)

const form = reactive({
  category_id: '',
  code: '',
  name: '',
  brand: '',
  description: '',
  specsText: '',
  image_url: '',
  stock_total: 1,
  condition: 'good',
  location: '',
  is_active: true,
})

let debounceTimer = null

async function loadCategories() {
  const { data } = await adminApi.getCategories()
  categories.value = data.data || []
}

async function loadItems() {
  loading.value = true
  try {
    const params = { per_page: 50 }
    if (search.value.trim()) params.search = search.value.trim()
    if (categoryFilter.value) params.category_id = categoryFilter.value
    const { data } = await adminApi.getItems(params)
    items.value = data.data || []
  } catch (err) {
    toast.error(extractErrorMessage(err))
  } finally {
    loading.value = false
  }
}

function openCreate() {
  editingId.value = null
  errorMsg.value = ''
  imageFile.value = null
  form.category_id = categories.value[0]?.id || ''
  form.code = ''
  form.name = ''
  form.brand = ''
  form.description = ''
  form.specsText = ''
  form.image_url = ''
  form.stock_total = 1
  form.condition = 'good'
  form.location = ''
  form.is_active = true
  modalOpen.value = true
}

function openEdit(item) {
  editingId.value = item.id
  errorMsg.value = ''
  imageFile.value = null
  form.category_id = item.category_id
  form.code = item.code
  form.name = item.name
  form.brand = item.brand || ''
  form.description = item.description || ''
  form.specsText = item.specifications
    ? Object.entries(item.specifications).map(([k, v]) => `${k}: ${v}`).join('\n')
    : ''
  form.image_url = item.image_url || ''
  form.stock_total = item.stock_total
  form.condition = item.condition
  form.location = item.location || ''
  form.is_active = Boolean(item.is_active)
  modalOpen.value = true
}

function onFileChange(event) {
  imageFile.value = event.target.files?.[0] || null
}

function buildSpecsJson(text) {
  const lines = text.split('\n').map((l) => l.trim()).filter(Boolean)
  if (!lines.length) return null
  const obj = {}
  for (const line of lines) {
    const idx = line.indexOf(':')
    if (idx > 0) {
      const key = line.slice(0, idx).trim()
      const val = line.slice(idx + 1).trim()
      if (key && val) obj[key] = val
    }
  }
  return Object.keys(obj).length ? obj : null
}

async function handleSave() {
  saving.value = true
  errorMsg.value = ''
  try {
    const fd = new FormData()
    fd.append('category_id', String(form.category_id))
    if (form.code.trim()) fd.append('code', form.code.trim())
    fd.append('name', form.name.trim())
    fd.append('brand', form.brand.trim())
    fd.append('description', form.description.trim())
    const specs = buildSpecsJson(form.specsText)
    if (specs) fd.append('specifications', JSON.stringify(specs))
    if (form.image_url.trim()) fd.append('image_url', form.image_url.trim())
    if (imageFile.value) fd.append('image', imageFile.value)
    fd.append('stock_total', String(form.stock_total))
    fd.append('condition', form.condition)
    fd.append('location', form.location.trim())
    fd.append('is_active', form.is_active ? '1' : '0')

    if (editingId.value) {
      await adminApi.updateItem(editingId.value, fd)
      toast.success('Data alat berhasil diperbarui.')
    } else {
      await adminApi.createItem(fd)
      toast.success('Alat baru berhasil ditambahkan.')
    }
    modalOpen.value = false
    await loadItems()
  } catch (err) {
    errorMsg.value = extractErrorMessage(err)
  } finally {
    saving.value = false
  }
}

async function handleDelete(item) {
  const confirmed = await dialog.confirm({
    title: 'Hapus Alat?',
    message: `Alat "${item.name}" (${item.code}) akan dihapus permanen dari inventaris.`,
    confirmText: 'Hapus Alat',
    cancelText: 'Batal',
    variant: 'danger',
  })
  if (!confirmed) return
  try {
    await adminApi.deleteItem(item.id)
    toast.success('Alat berhasil dihapus.')
    await loadItems()
  } catch (err) {
    toast.error(extractErrorMessage(err))
  }
}

watch(search, () => {
  clearTimeout(debounceTimer)
  debounceTimer = setTimeout(loadItems, 300)
})

watch(categoryFilter, loadItems)

onMounted(async () => {
  await Promise.all([loadCategories(), loadItems()])
})
</script>

<template>
  <div class="space-y-5 sm:space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
      <div>
        <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Inventaris Alat</h1>
        <p class="mt-1 text-sm font-medium text-slate-600">Tambah, perbarui stok, spesifikasi, dan status ketersediaan peralatan.</p>
      </div>
      <button type="button" class="inline-flex items-center justify-center gap-2 retro-btn bg-[#F95738] px-4 py-2.5 text-sm text-white hover:bg-[#E54628]" @click="openCreate">
        <Plus class="h-4 w-4" />
        Tambah Alat
      </button>
    </div>

    <div class="flex flex-col gap-2.5 sm:flex-row retro-card p-3.5 sm:p-4">
      <div class="relative flex-1">
        <Search class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-600" />
        <input v-model="search" type="text" placeholder="Cari nama, kode, atau merek..." class="w-full retro-input py-2 pl-10 pr-4 text-sm font-medium" />
      </div>
      <select v-model="categoryFilter" class="retro-input px-3.5 py-2 text-sm font-bold">
        <option value="">Semua Kategori</option>
        <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
      </select>
    </div>

    <div v-if="loading" class="h-64 animate-pulse rounded-2xl border-2 border-slate-900 bg-white/60" />

    <template v-else>
      <div class="space-y-3 md:hidden">
        <article v-for="item in items" :key="item.id" class="retro-card p-4 space-y-3">
          <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
              <span class="font-mono text-[11px] font-extrabold text-[#F95738]">{{ item.code }}</span>
              <h3 class="text-sm font-extrabold text-slate-900 leading-snug">{{ item.name }}</h3>
              <p class="text-xs font-medium text-slate-500">{{ item.category?.name }}</p>
            </div>
            <StatusBadge :status="item.is_active ? 'active' : 'inactive'" type="active" />
          </div>

          <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs font-bold text-slate-700">
            <span class="inline-flex items-center gap-1"><Layers class="h-3.5 w-3.5" /> {{ item.stock_available }} / {{ item.stock_total }}</span>
            <span class="inline-flex items-center gap-1"><MapPin class="h-3.5 w-3.5" /> {{ item.location || '-' }}</span>
          </div>

          <div class="flex items-center justify-between pt-2.5 border-t-2 border-slate-900/10">
            <StatusBadge :status="item.condition" type="condition" />
            <div class="flex items-center gap-2">
              <button type="button" class="inline-flex items-center gap-1 retro-btn bg-[#FDCB35] px-3 py-1.5 text-xs text-slate-900" @click="openEdit(item)">
                <Pencil class="h-3.5 w-3.5" /> Edit
              </button>
              <button type="button" class="retro-btn bg-rose-100 p-1.5 text-[#F95738]" @click="handleDelete(item)">
                <Trash2 class="h-4 w-4" />
              </button>
            </div>
          </div>
        </article>
      </div>

      <div class="hidden md:block retro-card overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-left text-sm">
            <thead class="border-b-2 border-slate-900 bg-[#F9F6EE] text-[11px] font-extrabold uppercase tracking-wider text-slate-700">
              <tr>
                <th class="px-5 py-3.5">Alat</th>
                <th class="px-4 py-3.5">Kategori</th>
                <th class="px-4 py-3.5">Stok</th>
                <th class="px-4 py-3.5">Kondisi</th>
                <th class="px-4 py-3.5">Status</th>
                <th class="px-5 py-3.5 text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y-2 divide-slate-900/10">
              <tr v-for="item in items" :key="item.id" class="hover:bg-[#F9F6EE]/60">
                <td class="px-5 py-3.5">
                  <p class="font-extrabold text-slate-900">{{ item.name }}</p>
                  <p class="text-xs font-semibold text-slate-500 font-mono">{{ item.code }} · {{ item.location || '-' }}</p>
                </td>
                <td class="px-4 py-3.5 font-bold text-slate-700">{{ item.category?.name }}</td>
                <td class="px-4 py-3.5 font-extrabold text-slate-900">{{ item.stock_available }} / {{ item.stock_total }}</td>
                <td class="px-4 py-3.5"><StatusBadge :status="item.condition" type="condition" /></td>
                <td class="px-4 py-3.5"><StatusBadge :status="item.is_active ? 'active' : 'inactive'" type="active" /></td>
                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                  <div class="inline-flex gap-1.5">
                    <button type="button" class="retro-btn bg-[#FDCB35] p-1.5 text-slate-900" title="Edit" @click="openEdit(item)">
                      <Pencil class="h-4 w-4" />
                    </button>
                    <button type="button" class="retro-btn bg-rose-100 p-1.5 text-[#F95738]" title="Hapus" @click="handleDelete(item)">
                      <Trash2 class="h-4 w-4" />
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </template>

    <!-- Add/Edit Modal -->
    <Transition name="fade">
      <div v-if="modalOpen" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-950/55 p-0 sm:p-4 backdrop-blur-[1px]" @click.self="modalOpen = false">
        <div class="flex max-h-[92vh] w-full max-w-2xl flex-col retro-window rounded-b-none sm:rounded-b-3xl">
          <div class="flex shrink-0 items-center justify-between border-b-2 border-slate-900 bg-[#F95738] px-5 py-3">
            <span class="font-mono text-xs font-extrabold tracking-widest text-white uppercase">{{ editingId ? 'EDIT ALAT' : 'TAMBAH ALAT' }}</span>
            <button type="button" class="rounded-lg border-2 border-slate-900 bg-white p-1 text-slate-900" @click="modalOpen = false">
              <X class="h-4 w-4" />
            </button>
          </div>

          <form id="item-form" class="flex-1 overflow-y-auto p-5 sm:p-6 space-y-4 bg-white" @submit.prevent="handleSave">
            <div v-if="errorMsg" class="flex items-start gap-2 rounded-xl border-2 border-slate-900 bg-rose-100 p-3 text-xs font-bold text-rose-800">
              <AlertCircle class="h-4 w-4 shrink-0 mt-0.5" />
              <p>{{ errorMsg }}</p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
              <div>
                <label class="mb-1.5 block text-[11px] font-extrabold uppercase text-slate-900">Kategori</label>
                <select v-model="form.category_id" required class="w-full retro-input px-3 py-2 text-sm font-bold">
                  <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
                </select>
              </div>
              <div>
                <label class="mb-1.5 block text-[11px] font-extrabold uppercase text-slate-900">Kode Alat (kosong = otomatis)</label>
                <input v-model="form.code" type="text" placeholder="IBM-CAM-003" class="w-full retro-input px-3 py-2 text-sm font-mono font-bold uppercase" />
              </div>
              <div class="sm:col-span-2">
                <label class="mb-1.5 block text-[11px] font-extrabold uppercase text-slate-900">Nama Alat</label>
                <input v-model="form.name" type="text" required placeholder="Contoh: Sony FX3 Cinema Line" class="w-full retro-input px-3 py-2 text-sm font-medium" />
              </div>
              <div>
                <label class="mb-1.5 block text-[11px] font-extrabold uppercase text-slate-900">Merek</label>
                <input v-model="form.brand" type="text" placeholder="Sony" class="w-full retro-input px-3 py-2 text-sm font-medium" />
              </div>
              <div>
                <label class="mb-1.5 block text-[11px] font-extrabold uppercase text-slate-900">Lokasi Rak / Lemari</label>
                <input v-model="form.location" type="text" placeholder="Lemari A - Rak 3" class="w-full retro-input px-3 py-2 text-sm font-medium" />
              </div>
              <div>
                <label class="mb-1.5 block text-[11px] font-extrabold uppercase text-slate-900">Total Stok</label>
                <input v-model.number="form.stock_total" type="number" min="1" required class="w-full retro-input px-3 py-2 text-sm font-bold" />
              </div>
              <div>
                <label class="mb-1.5 block text-[11px] font-extrabold uppercase text-slate-900">Kondisi</label>
                <select v-model="form.condition" class="w-full retro-input px-3 py-2 text-sm font-bold">
                  <option value="good">Baik</option>
                  <option value="fair">Cukup</option>
                  <option value="maintenance">Perawatan</option>
                </select>
              </div>
              <div class="sm:col-span-2">
                <label class="mb-1.5 block text-[11px] font-extrabold uppercase text-slate-900">Deskripsi</label>
                <textarea v-model="form.description" rows="2" class="w-full retro-input px-3 py-2 text-sm font-medium" />
              </div>
              <div class="sm:col-span-2">
                <label class="mb-1.5 block text-[11px] font-extrabold uppercase text-slate-900">Spesifikasi (per baris: <code>Label: Nilai</code>)</label>
                <textarea v-model="form.specsText" rows="3" placeholder="Sensor: Full-Frame&#10;Mount: E-Mount" class="w-full retro-input px-3 py-2 text-sm font-mono font-medium" />
              </div>
              <div>
                <label class="mb-1.5 block text-[11px] font-extrabold uppercase text-slate-900">Upload Foto (Opsional)</label>
                <input type="file" accept="image/*" class="w-full text-xs font-medium text-slate-700 file:mr-3 file:rounded-lg file:border-2 file:border-slate-900 file:bg-[#FDCB35] file:px-3 file:py-1.5 file:font-extrabold file:text-slate-900" @change="onFileChange" />
              </div>
              <div>
                <label class="mb-1.5 block text-[11px] font-extrabold uppercase text-slate-900">atau URL Gambar</label>
                <input v-model="form.image_url" type="url" placeholder="https://..." class="w-full retro-input px-3 py-2 text-sm font-medium" />
              </div>
              <div class="sm:col-span-2 flex items-center gap-2.5">
                <input id="item-active" v-model="form.is_active" type="checkbox" class="h-4 w-4 rounded border-2 border-slate-900 accent-[#F95738]" />
                <label for="item-active" class="text-sm font-bold text-slate-900">Tampilkan alat di katalog (Aktif)</label>
              </div>
            </div>
          </form>

          <div class="flex shrink-0 justify-end gap-2 border-t-2 border-slate-900 bg-[#F9F6EE] px-5 sm:px-6 py-3.5">
            <button type="button" class="retro-btn bg-white px-4 py-2 text-sm text-slate-900" @click="modalOpen = false">Batal</button>
            <button type="submit" form="item-form" :disabled="saving" class="retro-btn bg-[#F95738] px-5 py-2 text-sm text-white hover:bg-[#E54628]">
              {{ saving ? 'Menyimpan...' : 'Simpan' }}
            </button>
          </div>
        </div>
      </div>
    </Transition>
  </div>
</template>

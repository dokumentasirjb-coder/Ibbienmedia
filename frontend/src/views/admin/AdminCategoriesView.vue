<script setup>
import { onMounted, reactive, ref } from 'vue'
import { Plus, Pencil, Trash2, X, AlertCircle } from 'lucide-vue-next'
import { adminApi } from '@/api/admin'
import { useDialogStore } from '@/stores/dialog'
import { useToastStore } from '@/stores/toast'
import { extractErrorMessage } from '@/utils/format'
import CategoryIcon from '@/components/CategoryIcon.vue'

const dialog = useDialogStore()
const toast = useToastStore()

const categories = ref([])
const loading = ref(true)
const modalOpen = ref(false)
const editingId = ref(null)
const saving = ref(false)
const errorMsg = ref('')

const iconOptions = ['Camera', 'Aperture', 'Mic', 'Lightbulb', 'Video', 'Briefcase', 'Box']
const tileColors = ['bg-[#FDCB35]', 'bg-[#F95738] text-white', 'bg-emerald-400', 'bg-sky-400', 'bg-purple-400', 'bg-rose-400 text-white']

const form = reactive({ name: '', description: '', icon: 'Box' })

async function loadCategories() {
  loading.value = true
  try {
    const { data } = await adminApi.getCategories()
    categories.value = data.data || []
  } catch (err) {
    toast.error(extractErrorMessage(err))
  } finally {
    loading.value = false
  }
}

function openCreate() {
  editingId.value = null
  errorMsg.value = ''
  form.name = ''
  form.description = ''
  form.icon = 'Camera'
  modalOpen.value = true
}

function openEdit(cat) {
  editingId.value = cat.id
  errorMsg.value = ''
  form.name = cat.name
  form.description = cat.description || ''
  form.icon = cat.icon || 'Box'
  modalOpen.value = true
}

async function handleSave() {
  saving.value = true
  errorMsg.value = ''
  try {
    if (editingId.value) {
      await adminApi.updateCategory(editingId.value, { ...form })
      toast.success('Kategori berhasil diperbarui.')
    } else {
      await adminApi.createCategory({ ...form })
      toast.success('Kategori baru berhasil ditambahkan.')
    }
    modalOpen.value = false
    await loadCategories()
  } catch (err) {
    errorMsg.value = extractErrorMessage(err)
  } finally {
    saving.value = false
  }
}

async function handleDelete(cat) {
  const confirmed = await dialog.confirm({
    title: 'Hapus Kategori?',
    message: `Kategori "${cat.name}" akan dihapus permanen dari daftar kategori.`,
    confirmText: 'Hapus Kategori',
    cancelText: 'Batal',
    variant: 'danger',
  })
  if (!confirmed) return
  try {
    await adminApi.deleteCategory(cat.id)
    toast.success('Kategori berhasil dihapus.')
    await loadCategories()
  } catch (err) {
    toast.error(extractErrorMessage(err))
  }
}

onMounted(loadCategories)
</script>

<template>
  <div class="space-y-5 sm:space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
      <div>
        <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Kategori Peralatan</h1>
        <p class="mt-1 text-sm font-medium text-slate-600">Kelompokkan peralatan inventaris agar mudah dicari pengguna.</p>
      </div>
      <button type="button" class="inline-flex items-center justify-center gap-2 retro-btn bg-[#F95738] px-4 py-2.5 text-sm text-white hover:bg-[#E54628]" @click="openCreate">
        <Plus class="h-4 w-4" />
        Tambah Kategori
      </button>
    </div>

    <div v-if="loading" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
      <div v-for="n in 6" :key="n" class="h-36 animate-pulse rounded-2xl border-2 border-slate-900 bg-white/60" />
    </div>

    <div v-else class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
      <div v-for="(cat, idx) in categories" :key="cat.id" class="retro-card p-5 flex flex-col justify-between">
        <div class="flex items-start gap-3.5">
          <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border-2 border-slate-900 shadow-[2px_2px_0_#111827]" :class="tileColors[idx % tileColors.length]">
            <CategoryIcon :name="cat.icon || 'Box'" class="h-6 w-6" />
          </div>
          <div class="min-w-0 flex-1">
            <h3 class="text-base font-extrabold text-slate-900">{{ cat.name }}</h3>
            <p class="mt-0.5 text-xs font-medium text-slate-600 line-clamp-2">{{ cat.description || 'Tidak ada deskripsi.' }}</p>
          </div>
        </div>

        <div class="mt-5 flex items-center justify-between border-t-2 border-slate-900/10 pt-3.5">
          <span class="rounded-full border-2 border-slate-900 bg-[#F9F6EE] px-2.5 py-0.5 text-[11px] font-extrabold text-slate-900">{{ cat.items_count }} alat</span>
          <div class="inline-flex gap-1.5">
            <button type="button" class="retro-btn bg-[#FDCB35] p-1.5 text-slate-900" @click="openEdit(cat)">
              <Pencil class="h-4 w-4" />
            </button>
            <button type="button" class="retro-btn bg-rose-100 p-1.5 text-[#F95738]" @click="handleDelete(cat)">
              <Trash2 class="h-4 w-4" />
            </button>
          </div>
        </div>
      </div>
    </div>

    <Transition name="fade">
      <div v-if="modalOpen" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-950/55 p-0 sm:p-4 backdrop-blur-[1px]" @click.self="modalOpen = false">
        <div class="w-full max-w-md retro-window rounded-b-none sm:rounded-b-3xl">
          <div class="flex items-center justify-between border-b-2 border-slate-900 bg-[#F95738] px-5 py-3">
            <span class="font-mono text-xs font-extrabold tracking-widest text-white uppercase">{{ editingId ? 'EDIT KATEGORI' : 'TAMBAH KATEGORI' }}</span>
            <button type="button" class="rounded-lg border-2 border-slate-900 bg-white p-1 text-slate-900" @click="modalOpen = false">
              <X class="h-4 w-4" />
            </button>
          </div>
          <form class="p-6 space-y-4 bg-white" @submit.prevent="handleSave">
            <div v-if="errorMsg" class="flex items-start gap-2 rounded-xl border-2 border-slate-900 bg-rose-100 p-3 text-xs font-bold text-rose-800">
              <AlertCircle class="h-4 w-4 shrink-0 mt-0.5" />
              <p>{{ errorMsg }}</p>
            </div>
            <div>
              <label class="mb-1.5 block text-[11px] font-extrabold uppercase text-slate-900">Nama Kategori</label>
              <input v-model="form.name" type="text" required placeholder="Contoh: Monitor & Recorder" class="w-full retro-input px-3.5 py-2 text-sm font-medium" />
            </div>
            <div>
              <label class="mb-1.5 block text-[11px] font-extrabold uppercase text-slate-900">Ikon</label>
              <div class="flex flex-wrap gap-2">
                <button
                  v-for="ic in iconOptions"
                  :key="ic"
                  type="button"
                  class="flex h-10 w-10 items-center justify-center rounded-xl border-2 border-slate-900 transition"
                  :class="form.icon === ic ? 'bg-[#FDCB35] text-slate-900 shadow-[2px_2px_0_#111827]' : 'bg-white text-slate-600 hover:bg-[#F9F6EE]'"
                  @click="form.icon = ic"
                >
                  <CategoryIcon :name="ic" class="h-5 w-5" />
                </button>
              </div>
            </div>
            <div>
              <label class="mb-1.5 block text-[11px] font-extrabold uppercase text-slate-900">Deskripsi</label>
              <textarea v-model="form.description" rows="2" class="w-full retro-input px-3.5 py-2 text-sm font-medium" />
            </div>
            <div class="flex justify-end gap-2 pt-2">
              <button type="button" class="retro-btn bg-white px-4 py-2 text-sm text-slate-900" @click="modalOpen = false">Batal</button>
              <button type="submit" :disabled="saving" class="retro-btn bg-[#F95738] px-5 py-2 text-sm text-white hover:bg-[#E54628]">
                {{ saving ? 'Menyimpan...' : 'Simpan' }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </Transition>
  </div>
</template>

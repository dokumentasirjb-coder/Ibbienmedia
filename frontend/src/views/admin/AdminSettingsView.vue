<script setup>
import { onMounted, reactive, ref } from 'vue'
import { Upload, Trash2, Clapperboard, AlertCircle, Globe, Check } from 'lucide-vue-next'
import { settingsApi } from '@/api/settings'
import { useBrandingStore } from '@/stores/branding'
import { useToastStore } from '@/stores/toast'
import { extractErrorMessage } from '@/utils/format'

const brandingStore = useBrandingStore()
const toast = useToastStore()

const loading = ref(true)
const saving = ref(false)
const errorMsg = ref('')

const form = reactive({ site_name: '', site_tagline: '' })

const currentLogo = ref(null)
const currentFavicon = ref(null)
const logoFile = ref(null)
const faviconFile = ref(null)
const logoPreview = ref(null)
const faviconPreview = ref(null)
const removeLogo = ref(false)
const removeFavicon = ref(false)

async function loadSettings() {
  loading.value = true
  try {
    const { data } = await settingsApi.getAdmin()
    const d = data.data
    form.site_name = d.site_name || 'Ibbien Media'
    form.site_tagline = d.site_tagline || 'Inventaris Alat'
    currentLogo.value = d.logo_url || null
    currentFavicon.value = d.favicon_url || null
    brandingStore.apply(d)
  } catch (err) {
    toast.error(extractErrorMessage(err))
  } finally {
    loading.value = false
  }
}

function onLogoChange(event) {
  const file = event.target.files?.[0]
  if (!file) return
  logoFile.value = file
  removeLogo.value = false
  logoPreview.value = URL.createObjectURL(file)
}

function clearLogo() {
  logoFile.value = null
  logoPreview.value = null
  currentLogo.value = null
  removeLogo.value = true
}

function onFaviconChange(event) {
  const file = event.target.files?.[0]
  if (!file) return
  faviconFile.value = file
  removeFavicon.value = false
  faviconPreview.value = URL.createObjectURL(file)
}

function clearFavicon() {
  faviconFile.value = null
  faviconPreview.value = null
  currentFavicon.value = null
  removeFavicon.value = true
}

async function handleSave() {
  saving.value = true
  errorMsg.value = ''
  try {
    const fd = new FormData()
    fd.append('site_name', form.site_name.trim())
    fd.append('site_tagline', form.site_tagline.trim())
    if (logoFile.value) fd.append('logo', logoFile.value)
    if (removeLogo.value) fd.append('remove_logo', '1')
    if (faviconFile.value) fd.append('favicon', faviconFile.value)
    if (removeFavicon.value) fd.append('remove_favicon', '1')

    const { data } = await settingsApi.updateAdmin(fd)
    const d = data.data
    currentLogo.value = d.logo_url || null
    currentFavicon.value = d.favicon_url || null
    logoFile.value = null
    faviconFile.value = null
    logoPreview.value = null
    faviconPreview.value = null
    removeLogo.value = false
    removeFavicon.value = false
    brandingStore.apply(d)
    toast.success('Pengaturan tampilan berhasil disimpan!')
  } catch (err) {
    errorMsg.value = extractErrorMessage(err)
  } finally {
    saving.value = false
  }
}

onMounted(loadSettings)
</script>

<template>
  <div class="space-y-6 max-w-4xl">
    <div>
      <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Pengaturan Tampilan</h1>
      <p class="mt-1 text-sm font-medium text-slate-600">Sesuaikan nama situs, tagline, logo, dan ikon favicon browser.</p>
    </div>

    <div v-if="loading" class="h-72 animate-pulse rounded-2xl border-2 border-slate-900 bg-white/60" />

    <form v-else class="space-y-6" @submit.prevent="handleSave">
      <div v-if="errorMsg" class="flex items-start gap-2 rounded-xl border-2 border-slate-900 bg-rose-100 p-3.5 text-xs font-bold text-rose-800">
        <AlertCircle class="h-4 w-4 shrink-0 mt-0.5" />
        <p>{{ errorMsg }}</p>
      </div>

      <section class="retro-card p-5 sm:p-6 space-y-4">
        <h2 class="text-base font-extrabold text-slate-900">Identitas Website</h2>
        <div class="grid gap-4 sm:grid-cols-2">
          <div>
            <label class="mb-1.5 block text-[11px] font-extrabold uppercase tracking-wider text-slate-900">Nama Website / Lembaga</label>
            <input v-model="form.site_name" type="text" required maxlength="100" placeholder="Ibbien Media" class="w-full retro-input px-3.5 py-2.5 text-sm font-medium" />
          </div>
          <div>
            <label class="mb-1.5 block text-[11px] font-extrabold uppercase tracking-wider text-slate-900">Tagline Singkat</label>
            <input v-model="form.site_tagline" type="text" maxlength="120" placeholder="Inventaris Alat" class="w-full retro-input px-3.5 py-2.5 text-sm font-medium" />
          </div>
        </div>
      </section>

      <section class="retro-card p-5 sm:p-6 space-y-4">
        <div>
          <h2 class="text-base font-extrabold text-slate-900">Logo Website</h2>
          <p class="text-xs font-medium text-slate-500 mt-0.5">Format PNG, JPG, WEBP, atau SVG (maks. 2 MB).</p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
          <div class="rounded-xl border-2 border-slate-900 bg-[#F9F6EE] p-4 flex items-center gap-3">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-xl border-2 border-slate-900 bg-white">
              <img v-if="logoPreview || currentLogo" :src="logoPreview || currentLogo" alt="Logo Light" class="h-full w-full object-contain p-1" />
              <Clapperboard v-else class="h-6 w-6 text-[#F95738]" />
            </div>
            <div class="leading-tight min-w-0">
              <p class="text-[10px] font-extrabold text-slate-500 uppercase tracking-wider mb-0.5">Preview Terang</p>
              <p class="truncate text-sm font-extrabold text-slate-900">{{ form.site_name || 'Ibbien Media' }}</p>
            </div>
          </div>

          <div class="rounded-xl border-2 border-slate-900 bg-slate-900 p-4 flex items-center gap-3">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-xl border-2 border-white/20 bg-white">
              <img v-if="logoPreview || currentLogo" :src="logoPreview || currentLogo" alt="Logo Dark" class="h-full w-full object-contain p-1" />
              <Clapperboard v-else class="h-6 w-6 text-[#F95738]" />
            </div>
            <div class="leading-tight min-w-0">
              <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider mb-0.5">Preview Gelap</p>
              <p class="truncate text-sm font-extrabold text-white">{{ form.site_name || 'Ibbien Media' }}</p>
            </div>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-3">
          <label class="inline-flex items-center gap-2 retro-btn bg-[#FDCB35] px-4 py-2 text-xs text-slate-900 cursor-pointer">
            <Upload class="h-4 w-4" />
            Unggah Logo Baru
            <input type="file" accept=".png,.jpg,.jpeg,.webp,.svg" class="hidden" @change="onLogoChange" />
          </label>
          <button v-if="logoPreview || currentLogo" type="button" class="inline-flex items-center gap-1.5 retro-btn bg-rose-100 px-3.5 py-2 text-xs text-[#F95738]" @click="clearLogo">
            <Trash2 class="h-3.5 w-3.5" />
            Hapus Logo
          </button>
        </div>
      </section>

      <section class="retro-card p-5 sm:p-6 space-y-4">
        <div>
          <h2 class="text-base font-extrabold text-slate-900">Icon Favicon Browser</h2>
          <p class="text-xs font-medium text-slate-500 mt-0.5">Format ICO, PNG, atau SVG (maks. 1 MB).</p>
        </div>

        <div class="inline-flex items-center gap-2.5 rounded-t-xl border-2 border-slate-900 bg-[#F9F6EE] px-4 py-2.5 max-w-full">
          <img v-if="faviconPreview || currentFavicon" :src="faviconPreview || currentFavicon" alt="Favicon" class="h-4 w-4 shrink-0 rounded-xs object-contain" />
          <Globe v-else class="h-4 w-4 shrink-0 text-slate-700" />
          <span class="truncate text-xs font-bold text-slate-900 max-w-[220px]">
            {{ form.site_name || 'Ibbien Media' }} — {{ form.site_tagline || 'Inventaris Alat' }}
          </span>
        </div>

        <div class="flex flex-wrap items-center gap-3">
          <label class="inline-flex items-center gap-2 retro-btn bg-[#FDCB35] px-4 py-2 text-xs text-slate-900 cursor-pointer">
            <Upload class="h-4 w-4" />
            Unggah Favicon Baru
            <input type="file" accept=".ico,.png,.svg" class="hidden" @change="onFaviconChange" />
          </label>
          <button v-if="faviconPreview || currentFavicon" type="button" class="inline-flex items-center gap-1.5 retro-btn bg-rose-100 px-3.5 py-2 text-xs text-[#F95738]" @click="clearFavicon">
            <Trash2 class="h-3.5 w-3.5" />
            Hapus Favicon
          </button>
        </div>
      </section>

      <div class="flex justify-end">
        <button type="submit" :disabled="saving" class="inline-flex items-center justify-center gap-2 w-full sm:w-auto retro-btn bg-[#F95738] px-6 py-3 text-sm text-white hover:bg-[#E54628]">
          <Check class="h-4 w-4" />
          {{ saving ? 'Menyimpan...' : 'Simpan Pengaturan' }}
        </button>
      </div>
    </form>
  </div>
</template>

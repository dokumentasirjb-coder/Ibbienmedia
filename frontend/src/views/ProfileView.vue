<script setup>
import { reactive, ref, watchEffect } from 'vue'
import { User, ShieldCheck, AlertCircle } from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'
import { useToastStore } from '@/stores/toast'
import { extractErrorMessage } from '@/utils/format'
import StatusBadge from '@/components/StatusBadge.vue'

const authStore = useAuthStore()
const toast = useToastStore()

const errorMsg = ref('')
const form = reactive({
  name: '',
  phone: '',
  department: '',
  current_password: '',
  password: '',
  password_confirmation: '',
})

watchEffect(() => {
  if (authStore.user) {
    form.name = authStore.user.name || ''
    form.phone = authStore.user.phone || ''
    form.department = authStore.user.department || ''
  }
})

async function handleSave() {
  errorMsg.value = ''
  const payload = {
    name: form.name,
    phone: form.phone || null,
    department: form.department || null,
  }

  if (form.password) {
    payload.current_password = form.current_password
    payload.password = form.password
    payload.password_confirmation = form.password_confirmation
  }

  try {
    await authStore.updateProfile(payload)
    form.current_password = ''
    form.password = ''
    form.password_confirmation = ''
    toast.success('Profil berhasil diperbarui!')
  } catch (err) {
    errorMsg.value = extractErrorMessage(err)
  }
}
</script>

<template>
  <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6 lg:px-8">
    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900">Profil Saya</h1>
    <p class="mt-1 text-sm font-medium text-slate-600">Perbarui informasi akun dan kata sandi Anda.</p>

    <div class="mt-6 retro-card p-6 sm:p-8">
      <div class="flex flex-wrap items-center gap-4 pb-6 border-b-2 border-slate-900/10">
        <div class="flex h-14 w-14 items-center justify-center overflow-hidden rounded-2xl border-2 border-slate-900 bg-[#FDCB35] text-xl font-extrabold text-slate-900 shadow-[3px_3px_0_#111827]">
          <img v-if="authStore.user?.avatar_url" :src="authStore.user.avatar_url" alt="" class="h-full w-full object-cover" />
          <span v-else>{{ authStore.user?.name?.charAt(0)?.toUpperCase() || 'U' }}</span>
        </div>
        <div>
          <h2 class="text-lg font-extrabold text-slate-900">{{ authStore.user?.name }}</h2>
          <p class="text-sm font-medium text-slate-500">{{ authStore.user?.email }}</p>
        </div>
        <div class="ml-auto">
          <StatusBadge :status="authStore.user?.role || 'member'" type="role" />
        </div>
      </div>

      <form class="mt-6 space-y-5" @submit.prevent="handleSave">
        <div v-if="errorMsg" class="flex items-start gap-2 rounded-xl border-2 border-slate-900 bg-rose-100 p-3 text-xs font-bold text-rose-800">
          <AlertCircle class="h-4 w-4 shrink-0 mt-0.5" />
          <p>{{ errorMsg }}</p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
          <div class="sm:col-span-2">
            <label class="mb-1.5 block text-[11px] font-extrabold uppercase tracking-wider text-slate-900">
              <span class="inline-flex items-center gap-1"><User class="h-3.5 w-3.5" /> Nama Lengkap</span>
            </label>
            <input v-model="form.name" type="text" required class="w-full retro-input px-3.5 py-2.5 text-sm font-medium" />
          </div>
          <div>
            <label class="mb-1.5 block text-[11px] font-extrabold uppercase tracking-wider text-slate-900">No. Telepon / WhatsApp</label>
            <input v-model="form.phone" type="text" placeholder="0812xxxxxxxx" class="w-full retro-input px-3.5 py-2.5 text-sm font-medium" />
          </div>
          <div>
            <label class="mb-1.5 block text-[11px] font-extrabold uppercase tracking-wider text-slate-900">Divisi / Lembaga</label>
            <input v-model="form.department" type="text" placeholder="Tim Dokumentasi" class="w-full retro-input px-3.5 py-2.5 text-sm font-medium" />
          </div>
        </div>

        <div class="pt-5 border-t-2 border-slate-900/10">
          <h3 class="flex items-center gap-2 text-sm font-extrabold text-slate-900">
            <ShieldCheck class="h-4 w-4 text-[#F95738]" />
            Ubah Kata Sandi (Opsional)
          </h3>
          <p class="text-xs font-medium text-slate-500 mt-0.5">Biarkan kosong jika tidak ingin mengganti kata sandi.</p>

          <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2">
              <label class="mb-1.5 block text-[11px] font-extrabold uppercase tracking-wider text-slate-900">Password Saat Ini</label>
              <input v-model="form.current_password" type="password" class="w-full retro-input px-3.5 py-2.5 text-sm font-medium" />
            </div>
            <div>
              <label class="mb-1.5 block text-[11px] font-extrabold uppercase tracking-wider text-slate-900">Password Baru</label>
              <input v-model="form.password" type="password" minlength="6" class="w-full retro-input px-3.5 py-2.5 text-sm font-medium" />
            </div>
            <div>
              <label class="mb-1.5 block text-[11px] font-extrabold uppercase tracking-wider text-slate-900">Konfirmasi Password Baru</label>
              <input v-model="form.password_confirmation" type="password" minlength="6" class="w-full retro-input px-3.5 py-2.5 text-sm font-medium" />
            </div>
          </div>
        </div>

        <div class="flex justify-end pt-2">
          <button type="submit" :disabled="authStore.loading" class="retro-btn bg-[#F95738] px-6 py-2.5 text-sm text-white hover:bg-[#E54628]">
            {{ authStore.loading ? 'Menyimpan...' : 'Simpan Perubahan' }}
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup>
import { onMounted, ref, watch } from 'vue'
import { Search } from 'lucide-vue-next'
import { adminApi } from '@/api/admin'
import { useAuthStore } from '@/stores/auth'
import { useToastStore } from '@/stores/toast'
import { extractErrorMessage } from '@/utils/format'
import StatusBadge from '@/components/StatusBadge.vue'

const authStore = useAuthStore()
const toast = useToastStore()

const users = ref([])
const loading = ref(true)
const search = ref('')
const updatingId = ref(null)

let debounceTimer = null

async function loadUsers() {
  loading.value = true
  try {
    const params = { per_page: 50 }
    if (search.value.trim()) params.search = search.value.trim()
    const { data } = await adminApi.getUsers(params)
    users.value = data.data || []
  } catch (err) {
    toast.error(extractErrorMessage(err))
  } finally {
    loading.value = false
  }
}

async function updateRole(user, role) {
  updatingId.value = user.id
  try {
    await adminApi.updateUser(user.id, { role })
    toast.success(`Role ${user.name} diperbarui menjadi ${role}.`)
    await loadUsers()
  } catch (err) {
    toast.error(extractErrorMessage(err))
    await loadUsers()
  } finally {
    updatingId.value = null
  }
}

async function toggleActive(user) {
  updatingId.value = user.id
  try {
    await adminApi.updateUser(user.id, { is_active: !user.is_active })
    toast.success(`Status akun ${user.name} diperbarui.`)
    await loadUsers()
  } catch (err) {
    toast.error(extractErrorMessage(err))
  } finally {
    updatingId.value = null
  }
}

watch(search, () => {
  clearTimeout(debounceTimer)
  debounceTimer = setTimeout(loadUsers, 300)
})

onMounted(loadUsers)
</script>

<template>
  <div class="space-y-5 sm:space-y-6">
    <div>
      <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Kelola Pengguna</h1>
      <p class="mt-1 text-sm font-medium text-slate-600">Atur hak akses (role) dan status keaktifan akun anggota maupun admin.</p>
    </div>

    <div class="retro-card p-3.5 sm:p-4">
      <div class="relative max-w-md">
        <Search class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-600" />
        <input v-model="search" type="text" placeholder="Cari nama, email, atau divisi..." class="w-full retro-input py-2 pl-10 pr-4 text-sm font-medium" />
      </div>
    </div>

    <div v-if="loading" class="h-64 animate-pulse rounded-2xl border-2 border-slate-900 bg-white/60" />

    <template v-else>
      <div class="space-y-3 md:hidden">
        <article v-for="user in users" :key="user.id" class="retro-card p-4 space-y-3">
          <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
              <p class="text-sm font-extrabold text-slate-900 truncate">
                {{ user.name }}
                <span v-if="user.id === authStore.user?.id" class="ml-1 rounded border border-slate-900 bg-[#FDCB35] px-1.5 py-0.5 text-[10px] font-extrabold text-slate-900">Anda</span>
              </p>
              <p class="truncate text-xs font-medium text-slate-500">{{ user.email }}</p>
              <p class="mt-0.5 text-xs font-bold text-slate-600">{{ user.department || '-' }} · {{ user.loans_count }} pinjam</p>
            </div>
            <StatusBadge :status="user.is_active ? 'active' : 'inactive'" type="active" />
          </div>

          <div class="flex items-center gap-2 pt-2.5 border-t-2 border-slate-900/10">
            <select
              :value="user.role"
              :disabled="user.id === authStore.user?.id || updatingId === user.id"
              class="flex-1 retro-input px-3 py-2 text-xs font-extrabold disabled:opacity-50"
              @change="updateRole(user, $event.target.value)"
            >
              <option value="member">Anggota</option>
              <option value="admin">Admin</option>
            </select>
            <button
              type="button"
              :disabled="user.id === authStore.user?.id || updatingId === user.id"
              class="flex-1 retro-btn py-2 text-xs"
              :class="user.is_active ? 'bg-rose-100 text-[#F95738]' : 'bg-emerald-300 text-slate-900'"
              @click="toggleActive(user)"
            >
              {{ user.is_active ? 'Nonaktifkan' : 'Aktifkan' }}
            </button>
          </div>
        </article>
      </div>

      <div class="hidden md:block retro-card overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-left text-sm">
            <thead class="border-b-2 border-slate-900 bg-[#F9F6EE] text-[11px] font-extrabold uppercase tracking-wider text-slate-700">
              <tr>
                <th class="px-5 py-3.5">Pengguna</th>
                <th class="px-4 py-3.5">Divisi / Kontak</th>
                <th class="px-4 py-3.5">Total Pinjam</th>
                <th class="px-4 py-3.5">Role</th>
                <th class="px-4 py-3.5">Status</th>
                <th class="px-5 py-3.5 text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y-2 divide-slate-900/10">
              <tr v-for="user in users" :key="user.id" class="hover:bg-[#F9F6EE]/60">
                <td class="px-5 py-4">
                  <p class="font-extrabold text-slate-900">
                    {{ user.name }}
                    <span v-if="user.id === authStore.user?.id" class="ml-1.5 rounded border border-slate-900 bg-[#FDCB35] px-1.5 py-0.5 text-[10px] font-extrabold text-slate-900">Anda</span>
                  </p>
                  <p class="text-xs font-medium text-slate-500">{{ user.email }}</p>
                </td>
                <td class="px-4 py-4 text-xs font-semibold text-slate-700">
                  <p>{{ user.department || '-' }}</p>
                  <p class="text-slate-500 font-medium">{{ user.phone || '-' }}</p>
                </td>
                <td class="px-4 py-4 font-extrabold text-slate-900">{{ user.loans_count }}</td>
                <td class="px-4 py-4">
                  <select
                    :value="user.role"
                    :disabled="user.id === authStore.user?.id || updatingId === user.id"
                    class="retro-input px-2.5 py-1 text-xs font-extrabold disabled:opacity-50"
                    @change="updateRole(user, $event.target.value)"
                  >
                    <option value="member">Anggota</option>
                    <option value="admin">Admin</option>
                  </select>
                </td>
                <td class="px-4 py-4"><StatusBadge :status="user.is_active ? 'active' : 'inactive'" type="active" /></td>
                <td class="px-5 py-4 text-right">
                  <button
                    type="button"
                    :disabled="user.id === authStore.user?.id || updatingId === user.id"
                    class="retro-btn px-3 py-1.5 text-xs"
                    :class="user.is_active ? 'bg-rose-100 text-[#F95738]' : 'bg-emerald-300 text-slate-900'"
                    @click="toggleActive(user)"
                  >
                    {{ user.is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </template>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import {
  Package,
  CheckCircle2,
  Clock,
  ArrowUpRight,
  Users,
  AlertTriangle,
  Layers,
  Building2,
  FileText,
} from 'lucide-vue-next'
import { adminApi } from '@/api/admin'
import { useDialogStore } from '@/stores/dialog'
import { useToastStore } from '@/stores/toast'
import { extractErrorMessage, formatDate, isOverdue } from '@/utils/format'
import StatusBadge from '@/components/StatusBadge.vue'
import CategoryIcon from '@/components/CategoryIcon.vue'

const dialog = useDialogStore()
const toast = useToastStore()

const loading = ref(true)
const stats = ref({})
const recentLoans = ref([])
const categoryBreakdown = ref([])
const actingId = ref(null)

const catPalette = ['bg-[#FDCB35]', 'bg-[#F95738] text-white', 'bg-emerald-400', 'bg-sky-400', 'bg-purple-400', 'bg-rose-400 text-white']

function loanSummary(loan) {
  if (Array.isArray(loan.items) && loan.items.length > 1) {
    return `${loan.items[0].item?.name || 'Alat'} +${loan.items.length - 1} lainnya`
  }
  return loan.items?.[0]?.item?.name || loan.item?.name || 'Alat'
}

async function loadDashboard() {
  loading.value = true
  try {
    const { data } = await adminApi.getDashboard()
    stats.value = data.stats || {}
    recentLoans.value = data.recent_loans || []
    categoryBreakdown.value = data.category_breakdown || []
  } catch (err) {
    toast.error(extractErrorMessage(err))
  } finally {
    loading.value = false
  }
}

async function quickApprove(loan) {
  actingId.value = loan.id
  try {
    await adminApi.approveLoan(loan.id, { admin_notes: 'Disetujui melalui dashboard.' })
    toast.success(`Pengajuan ${loan.loan_code} disetujui.`)
    await loadDashboard()
  } catch (err) {
    toast.error(extractErrorMessage(err))
  } finally {
    actingId.value = null
  }
}

async function quickReject(loan) {
  const reason = await dialog.prompt({
    title: 'Tolak Pengajuan Peminjaman',
    message: `Masukkan alasan penolakan untuk pengajuan ${loan.loan_code}. Stok alat akan otomatis dikembalikan.`,
    placeholder: 'Tuliskan alasan penolakan...',
    confirmText: 'Tolak Pengajuan',
    cancelText: 'Batal',
    variant: 'danger',
  })
  if (!reason) return
  actingId.value = loan.id
  try {
    await adminApi.rejectLoan(loan.id, { admin_notes: reason })
    toast.success(`Pengajuan ${loan.loan_code} ditolak dan stok dikembalikan.`)
    await loadDashboard()
  } catch (err) {
    toast.error(extractErrorMessage(err))
  } finally {
    actingId.value = null
  }
}

onMounted(loadDashboard)
</script>

<template>
  <div class="space-y-6 sm:space-y-8">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
      <div>
        <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Dashboard Admin</h1>
        <p class="mt-1 text-sm font-medium text-slate-600">Ringkasan inventaris alat dan aktivitas peminjaman.</p>
      </div>
      <router-link :to="{ name: 'admin-loans' }" class="inline-flex items-center justify-center gap-1.5 retro-btn bg-[#F95738] px-4 py-2.5 text-sm text-white hover:bg-[#E54628]">
        Kelola Peminjaman
        <ArrowUpRight class="h-4 w-4" />
      </router-link>
    </div>

    <div v-if="loading" class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-3">
      <div v-for="n in 6" :key="n" class="h-24 sm:h-28 animate-pulse rounded-2xl border-2 border-slate-900 bg-white/60" />
    </div>

    <div v-else class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-3">
      <div class="retro-card p-4 sm:p-5">
        <div class="flex items-center justify-between gap-1">
          <p class="text-[11px] font-extrabold text-slate-500 uppercase tracking-wider">Jenis Alat</p>
          <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border-2 border-slate-900 bg-[#FDCB35] text-slate-900">
            <Package class="h-4 w-4" />
          </div>
        </div>
        <p class="mt-2 text-2xl sm:text-3xl font-extrabold text-slate-900">{{ stats.total_items ?? 0 }}</p>
        <p class="mt-0.5 text-[11px] font-bold text-slate-500">{{ stats.total_units ?? 0 }} total unit</p>
      </div>

      <div class="retro-card p-4 sm:p-5">
        <div class="flex items-center justify-between gap-1">
          <p class="text-[11px] font-extrabold text-slate-500 uppercase tracking-wider">Tersedia</p>
          <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border-2 border-slate-900 bg-emerald-400 text-slate-900">
            <CheckCircle2 class="h-4 w-4" />
          </div>
        </div>
        <p class="mt-2 text-2xl sm:text-3xl font-extrabold text-slate-900">{{ stats.available_units ?? 0 }}</p>
        <p class="mt-0.5 text-[11px] font-bold text-emerald-700">Siap dipinjam</p>
      </div>

      <div class="retro-card bg-[#FDCB35]/30 p-4 sm:p-5">
        <div class="flex items-center justify-between gap-1">
          <p class="text-[11px] font-extrabold text-slate-900 uppercase tracking-wider">Menunggu</p>
          <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border-2 border-slate-900 bg-[#FDCB35] text-slate-900">
            <Clock class="h-4 w-4" />
          </div>
        </div>
        <p class="mt-2 text-2xl sm:text-3xl font-extrabold text-slate-900">{{ stats.pending_loans ?? 0 }}</p>
        <p class="mt-0.5 text-[11px] font-bold text-slate-800">Perlu ditinjau</p>
      </div>

      <div class="retro-card p-4 sm:p-5">
        <div class="flex items-center justify-between gap-1">
          <p class="text-[11px] font-extrabold text-slate-500 uppercase tracking-wider">Dipinjam</p>
          <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border-2 border-slate-900 bg-sky-300 text-slate-900">
            <Layers class="h-4 w-4" />
          </div>
        </div>
        <p class="mt-2 text-2xl sm:text-3xl font-extrabold text-slate-900">{{ stats.borrowed_loans ?? 0 }}</p>
        <p class="mt-0.5 text-[11px] font-bold text-slate-500">{{ stats.approved_loans ?? 0 }} siap diambil</p>
      </div>

      <div class="retro-card bg-rose-100/70 p-4 sm:p-5">
        <div class="flex items-center justify-between gap-1">
          <p class="text-[11px] font-extrabold text-slate-900 uppercase tracking-wider">Terlambat</p>
          <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border-2 border-slate-900 bg-[#F95738] text-white">
            <AlertTriangle class="h-4 w-4" />
          </div>
        </div>
        <p class="mt-2 text-2xl sm:text-3xl font-extrabold text-slate-900">{{ stats.overdue_loans ?? 0 }}</p>
        <p class="mt-0.5 text-[11px] font-bold text-rose-800">{{ stats.returned_loans ?? 0 }} selesai</p>
      </div>

      <div class="retro-card p-4 sm:p-5">
        <div class="flex items-center justify-between gap-1">
          <p class="text-[11px] font-extrabold text-slate-500 uppercase tracking-wider">Pengguna</p>
          <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border-2 border-slate-900 bg-purple-300 text-slate-900">
            <Users class="h-4 w-4" />
          </div>
        </div>
        <p class="mt-2 text-2xl sm:text-3xl font-extrabold text-slate-900">{{ stats.total_users ?? 0 }}</p>
        <p class="mt-0.5 text-[11px] font-bold text-slate-500">Terdaftar</p>
      </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-12">
      <!-- Recent Loans -->
      <section class="lg:col-span-8 retro-card overflow-hidden">
        <div class="flex items-center justify-between border-b-2 border-slate-900 bg-[#F9F6EE] px-5 sm:px-6 py-4">
          <h2 class="text-base font-extrabold text-slate-900">Pengajuan Terbaru</h2>
          <router-link :to="{ name: 'admin-loans' }" class="text-xs font-extrabold text-[#F95738] hover:underline">Lihat semua →</router-link>
        </div>

        <div class="divide-y-2 divide-slate-900/10 md:hidden">
          <div v-for="loan in recentLoans" :key="loan.id" class="p-4 space-y-2.5">
            <div class="flex items-start justify-between gap-2">
              <div class="min-w-0">
                <p class="text-sm font-extrabold text-slate-900 truncate">{{ loanSummary(loan) }}</p>
                <p class="font-mono text-[11px] font-bold text-slate-500">{{ loan.loan_code }} · {{ loan.quantity }} unit</p>
              </div>
              <StatusBadge :status="loan.status" :overdue="isOverdue(loan)" />
            </div>
            <div class="flex flex-wrap items-center gap-2 text-xs text-slate-700">
              <span class="font-bold">{{ loan.user?.name }}</span>
              <span v-if="loan.borrower_type === 'external'" class="inline-flex items-center gap-1 rounded-full border border-slate-900 bg-purple-200 px-2 py-0.5 text-[10px] font-extrabold text-slate-900">
                <Building2 class="h-3 w-3" /> {{ loan.institution_name }}
              </span>
              <a v-if="loan.letter_url" :href="loan.letter_url" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-[11px] font-extrabold text-[#F95738] hover:underline">
                <FileText class="h-3 w-3" /> Surat
              </a>
            </div>
            <div v-if="loan.status === 'pending'" class="flex gap-2 pt-1">
              <button type="button" :disabled="actingId === loan.id" class="flex-1 retro-btn bg-emerald-400 py-2 text-xs text-slate-900" @click="quickApprove(loan)">Setujui</button>
              <button type="button" :disabled="actingId === loan.id" class="flex-1 retro-btn bg-rose-100 py-2 text-xs text-[#F95738]" @click="quickReject(loan)">Tolak</button>
            </div>
          </div>
          <p v-if="!loading && recentLoans.length === 0" class="p-8 text-center text-sm font-bold text-slate-500">Belum ada aktivitas peminjaman.</p>
        </div>

        <div class="hidden md:block overflow-x-auto">
          <table class="w-full text-left text-sm">
            <thead class="border-b-2 border-slate-900 bg-white text-[11px] font-extrabold uppercase tracking-wider text-slate-600">
              <tr>
                <th class="px-6 py-3">Kode / Alat</th>
                <th class="px-4 py-3">Peminjam</th>
                <th class="px-4 py-3">Jadwal</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-6 py-3 text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y-2 divide-slate-900/10">
              <tr v-for="loan in recentLoans" :key="loan.id" class="hover:bg-[#F9F6EE]/70">
                <td class="px-6 py-3.5">
                  <p class="font-extrabold text-slate-900">{{ loanSummary(loan) }}</p>
                  <p class="font-mono text-[11px] font-semibold text-slate-500">{{ loan.loan_code }} · {{ loan.quantity }} unit</p>
                </td>
                <td class="px-4 py-3.5">
                  <p class="font-bold text-slate-900">{{ loan.user?.name }}</p>
                  <p v-if="loan.borrower_type === 'external'" class="inline-flex items-center gap-1 text-[11px] font-extrabold text-purple-800">
                    <Building2 class="h-3 w-3" /> {{ loan.institution_name }}
                  </p>
                  <p v-else class="text-xs font-medium text-slate-500">{{ loan.user?.department || '-' }}</p>
                </td>
                <td class="px-4 py-3.5 text-xs font-bold text-slate-700 whitespace-nowrap">
                  {{ formatDate(loan.borrow_date) }}<br />
                  <span class="font-medium text-slate-500">s/d {{ formatDate(loan.due_date) }}</span>
                </td>
                <td class="px-4 py-3.5"><StatusBadge :status="loan.status" :overdue="isOverdue(loan)" /></td>
                <td class="px-6 py-3.5 text-right whitespace-nowrap">
                  <div v-if="loan.status === 'pending'" class="inline-flex gap-1.5">
                    <button type="button" :disabled="actingId === loan.id" class="retro-btn bg-emerald-400 px-2.5 py-1 text-xs text-slate-900" @click="quickApprove(loan)">Setujui</button>
                    <button type="button" :disabled="actingId === loan.id" class="retro-btn bg-rose-100 px-2.5 py-1 text-xs text-[#F95738]" @click="quickReject(loan)">Tolak</button>
                  </div>
                  <router-link v-else :to="{ name: 'admin-loans' }" class="text-xs font-extrabold text-[#F95738] hover:underline">Kelola</router-link>
                </td>
              </tr>
              <tr v-if="!loading && recentLoans.length === 0">
                <td colspan="5" class="px-6 py-10 text-center text-sm font-bold text-slate-500">Belum ada aktivitas peminjaman.</td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <!-- Category Summary -->
      <section class="lg:col-span-4 retro-card overflow-hidden">
        <div class="flex items-center justify-between border-b-2 border-slate-900 bg-[#F9F6EE] px-5 sm:px-6 py-4">
          <h2 class="text-base font-extrabold text-slate-900">Ringkasan Kategori</h2>
          <router-link :to="{ name: 'admin-categories' }" class="text-xs font-extrabold text-[#F95738] hover:underline">Kelola</router-link>
        </div>

        <div class="divide-y-2 divide-slate-900/10 px-5 sm:px-6 py-1">
          <div v-for="(cat, idx) in categoryBreakdown" :key="cat.id" class="flex items-center gap-3 py-3.5">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border-2 border-slate-900 shadow-[2px_2px_0_#111827]" :class="catPalette[idx % catPalette.length]">
              <CategoryIcon :name="cat.icon || 'Box'" class="h-5 w-5" />
            </div>
            <div class="min-w-0 flex-1">
              <p class="truncate text-sm font-extrabold text-slate-900">{{ cat.name }}</p>
              <p class="text-xs font-medium text-slate-500">{{ cat.items_count }} jenis alat</p>
            </div>
            <div class="text-right shrink-0">
              <p class="text-sm font-extrabold text-slate-900">{{ cat.available_units }}/{{ cat.total_units }}</p>
              <p class="text-[10px] font-bold uppercase text-slate-500">tersedia</p>
            </div>
          </div>
        </div>
      </section>
    </div>
  </div>
</template>

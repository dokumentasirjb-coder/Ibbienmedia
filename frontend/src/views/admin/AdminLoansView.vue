<script setup>
import { onMounted, reactive, ref, watch } from 'vue'
import { Search, X, Building2, FileText, Calendar } from 'lucide-vue-next'
import { adminApi } from '@/api/admin'
import { useDialogStore } from '@/stores/dialog'
import { useToastStore } from '@/stores/toast'
import { extractErrorMessage, formatDate, isOverdue } from '@/utils/format'
import StatusBadge from '@/components/StatusBadge.vue'
import EmptyState from '@/components/EmptyState.vue'

const dialog = useDialogStore()
const toast = useToastStore()

const statusTabs = [
  { value: '', label: 'Semua' },
  { value: 'pending', label: 'Menunggu' },
  { value: 'approved', label: 'Disetujui' },
  { value: 'borrowed', label: 'Dipinjam' },
  { value: 'overdue', label: 'Terlambat' },
  { value: 'returned', label: 'Dikembalikan' },
  { value: 'rejected', label: 'Ditolak' },
  { value: 'cancelled', label: 'Dibatalkan' },
]

const loans = ref([])
const loading = ref(true)
const activeTab = ref('')
const borrowerFilter = ref('')
const search = ref('')
const actingId = ref(null)

const returnModalOpen = ref(false)
const returnTarget = ref(null)
const returnForm = reactive({ return_condition: 'good', admin_notes: '' })

let debounceTimer = null

function loanItemsList(loan) {
  if (Array.isArray(loan.items) && loan.items.length > 0) {
    return loan.items.map((li) => ({ id: li.item_id, name: li.item?.name || 'Alat dihapus', quantity: li.quantity }))
  }
  return [{ id: loan.item_id, name: loan.item?.name || 'Alat dihapus', quantity: loan.quantity }]
}

async function loadLoans() {
  loading.value = true
  try {
    const params = { per_page: 50 }
    if (activeTab.value === 'overdue') params.overdue = 1
    else if (activeTab.value) params.status = activeTab.value
    if (borrowerFilter.value) params.borrower_type = borrowerFilter.value
    if (search.value.trim()) params.search = search.value.trim()

    const { data } = await adminApi.getLoans(params)
    loans.value = data.data || []
  } catch (err) {
    toast.error(extractErrorMessage(err))
  } finally {
    loading.value = false
  }
}

function selectTab(val) {
  activeTab.value = val
  loadLoans()
}

async function handleApprove(loan) {
  actingId.value = loan.id
  try {
    await adminApi.approveLoan(loan.id, { admin_notes: 'Disetujui. Alat siap diambil di ruang inventaris.' })
    toast.success(`${loan.loan_code} berhasil disetujui.`)
    await loadLoans()
  } catch (err) {
    toast.error(extractErrorMessage(err))
  } finally {
    actingId.value = null
  }
}

async function handleReject(loan) {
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
    toast.success(`${loan.loan_code} ditolak dan stok dikembalikan.`)
    await loadLoans()
  } catch (err) {
    toast.error(extractErrorMessage(err))
  } finally {
    actingId.value = null
  }
}

async function handleBorrow(loan) {
  actingId.value = loan.id
  try {
    await adminApi.borrowLoan(loan.id)
    toast.success(`${loan.loan_code} ditandai sudah diambil.`)
    await loadLoans()
  } catch (err) {
    toast.error(extractErrorMessage(err))
  } finally {
    actingId.value = null
  }
}

function openReturnModal(loan) {
  returnTarget.value = loan
  returnForm.return_condition = 'good'
  returnForm.admin_notes = ''
  returnModalOpen.value = true
}

async function submitReturn() {
  if (!returnTarget.value) return
  actingId.value = returnTarget.value.id
  try {
    await adminApi.returnLoan(returnTarget.value.id, {
      return_condition: returnForm.return_condition,
      admin_notes: returnForm.admin_notes || null,
    })
    toast.success(`${returnTarget.value.loan_code} dikembalikan & stok diperbarui.`)
    returnModalOpen.value = false
    await loadLoans()
  } catch (err) {
    toast.error(extractErrorMessage(err))
  } finally {
    actingId.value = null
  }
}

watch(search, () => {
  clearTimeout(debounceTimer)
  debounceTimer = setTimeout(loadLoans, 320)
})

watch(borrowerFilter, loadLoans)

onMounted(loadLoans)
</script>

<template>
  <div class="space-y-5 sm:space-y-6">
    <div>
      <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Kelola Peminjaman</h1>
      <p class="mt-1 text-sm font-medium text-slate-600">Setujui, tolak, tinjau surat pinjam lembaga luar, dan proses pengembalian.</p>
    </div>

    <div class="retro-card p-3.5 sm:p-4 space-y-3.5">
      <div class="flex flex-col gap-2.5 sm:flex-row">
        <div class="relative flex-1">
          <Search class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-600" />
          <input v-model="search" type="text" placeholder="Cari kode, peminjam, lembaga, atau alat..." class="w-full retro-input py-2 pl-10 pr-4 text-sm font-medium" />
        </div>
        <select v-model="borrowerFilter" class="retro-input px-3.5 py-2 text-sm font-bold">
          <option value="">Semua Jenis</option>
          <option value="internal">Internal</option>
          <option value="external">Lembaga Luar</option>
        </select>
      </div>

      <div class="flex flex-nowrap overflow-x-auto no-scrollbar pb-1 sm:flex-wrap items-center gap-2">
        <button
          v-for="tab in statusTabs"
          :key="tab.value"
          type="button"
          class="shrink-0 rounded-full border-2 border-slate-900 px-3.5 py-1.5 text-xs font-extrabold whitespace-nowrap transition"
          :class="activeTab === tab.value ? 'bg-[#F95738] text-white shadow-[2px_2px_0_#111827]' : 'bg-[#F9F6EE] text-slate-800 hover:bg-[#FDCB35]'"
          @click="selectTab(tab.value)"
        >
          {{ tab.label }}
        </button>
      </div>
    </div>

    <div v-if="loading" class="h-64 animate-pulse rounded-2xl border-2 border-slate-900 bg-white/60" />

    <EmptyState v-else-if="loans.length === 0" title="Tidak ada peminjaman" description="Belum ada data peminjaman yang sesuai dengan filter ini." />

    <template v-else>
      <!-- Mobile Cards -->
      <div class="space-y-3 md:hidden">
        <article v-for="loan in loans" :key="loan.id" class="retro-card p-4 space-y-3">
          <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
              <p class="font-mono text-xs font-extrabold text-slate-500">{{ loan.loan_code }}</p>
              <p class="mt-0.5 text-sm font-extrabold text-slate-900 truncate">{{ loan.user?.name }}</p>
              <p class="text-xs font-medium text-slate-500">{{ loan.user?.department || loan.user?.email }}</p>
            </div>
            <StatusBadge :status="loan.status" :overdue="isOverdue(loan)" />
          </div>

          <div v-if="loan.borrower_type === 'external'" class="flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center gap-1 rounded-full border-2 border-slate-900 bg-purple-300 px-2.5 py-0.5 text-[11px] font-extrabold text-slate-900">
              <Building2 class="h-3 w-3" /> {{ loan.institution_name || 'Lembaga Luar' }}
            </span>
            <a v-if="loan.letter_url" :href="loan.letter_url" target="_blank" rel="noopener" class="inline-flex items-center gap-1 retro-btn bg-white px-2.5 py-0.5 text-[11px] text-slate-900">
              <FileText class="h-3 w-3 text-[#F95738]" /> Lihat Surat Pinjam
            </a>
          </div>

          <div class="rounded-xl border-2 border-slate-900 bg-[#F9F6EE] p-3 space-y-1">
            <p class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500">Alat Dipinjam ({{ loan.quantity }} unit)</p>
            <div v-for="li in loanItemsList(loan)" :key="li.id" class="flex items-center justify-between text-xs gap-2">
              <span class="font-extrabold text-slate-900">{{ li.name }}</span>
              <span class="rounded border border-slate-900 bg-white px-1.5 py-0.5 font-extrabold text-slate-900">×{{ li.quantity }}</span>
            </div>
          </div>

          <div class="flex items-center gap-1.5 text-xs font-bold text-slate-700">
            <Calendar class="h-3.5 w-3.5 shrink-0" />
            <span>{{ formatDate(loan.borrow_date) }} s/d <strong :class="isOverdue(loan) ? 'text-[#F95738]' : 'text-slate-900'">{{ formatDate(loan.due_date) }}</strong></span>
          </div>

          <div class="text-xs font-medium text-slate-600">
            <p><span class="font-extrabold text-slate-900">Keperluan:</span> {{ loan.purpose }}</p>
            <p v-if="loan.notes" class="mt-0.5">Catatan: {{ loan.notes }}</p>
            <p v-if="loan.admin_notes" class="mt-1 font-bold text-[#F95738]">Admin: {{ loan.admin_notes }}</p>
          </div>

          <div v-if="['pending', 'approved', 'borrowed'].includes(loan.status)" class="flex flex-wrap gap-2 pt-2 border-t-2 border-slate-900/10">
            <template v-if="loan.status === 'pending'">
              <button type="button" :disabled="actingId === loan.id" class="flex-1 retro-btn bg-emerald-400 py-2 text-xs text-slate-900" @click="handleApprove(loan)">Setujui</button>
              <button type="button" :disabled="actingId === loan.id" class="flex-1 retro-btn bg-rose-100 py-2 text-xs text-[#F95738]" @click="handleReject(loan)">Tolak</button>
            </template>
            <template v-else-if="loan.status === 'approved'">
              <button type="button" :disabled="actingId === loan.id" class="flex-1 retro-btn bg-[#FDCB35] py-2 text-xs text-slate-900" @click="handleBorrow(loan)">Tandai Diambil</button>
              <button type="button" :disabled="actingId === loan.id" class="flex-1 retro-btn bg-white py-2 text-xs text-slate-900" @click="openReturnModal(loan)">Kembalikan</button>
            </template>
            <template v-else-if="loan.status === 'borrowed'">
              <button type="button" :disabled="actingId === loan.id" class="w-full retro-btn bg-emerald-400 py-2 text-xs text-slate-900" @click="openReturnModal(loan)">Tandai Dikembalikan</button>
            </template>
          </div>
        </article>
      </div>

      <!-- Desktop Table -->
      <div class="hidden md:block retro-card overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-left text-sm">
            <thead class="border-b-2 border-slate-900 bg-[#F9F6EE] text-[11px] font-extrabold uppercase tracking-wider text-slate-700">
              <tr>
                <th class="px-5 py-3.5">Kode & Alat</th>
                <th class="px-4 py-3.5">Peminjam / Lembaga</th>
                <th class="px-4 py-3.5">Jadwal</th>
                <th class="px-4 py-3.5">Keperluan</th>
                <th class="px-4 py-3.5">Status</th>
                <th class="px-5 py-3.5 text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y-2 divide-slate-900/10">
              <tr v-for="loan in loans" :key="loan.id" class="hover:bg-[#F9F6EE]/60 align-top">
                <td class="px-5 py-4 min-w-[220px]">
                  <p class="font-mono text-[11px] font-bold text-slate-500">{{ loan.loan_code }}</p>
                  <ul class="mt-1 space-y-0.5">
                    <li v-for="li in loanItemsList(loan)" :key="li.id" class="text-sm font-extrabold text-slate-900">
                      {{ li.name }} <span class="text-xs font-extrabold text-[#F95738]">×{{ li.quantity }}</span>
                    </li>
                  </ul>
                </td>
                <td class="px-4 py-4">
                  <p class="font-bold text-slate-900">{{ loan.user?.name }}</p>
                  <p class="text-xs font-medium text-slate-500">{{ loan.user?.department || loan.user?.email }}</p>
                  <div v-if="loan.borrower_type === 'external'" class="mt-1.5 flex flex-col items-start gap-1">
                    <span class="inline-flex items-center gap-1 rounded-full border border-slate-900 bg-purple-200 px-2 py-0.5 text-[10px] font-extrabold text-slate-900">
                      <Building2 class="h-3 w-3" /> {{ loan.institution_name || 'Lembaga Luar' }}
                    </span>
                    <a v-if="loan.letter_url" :href="loan.letter_url" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-[11px] font-extrabold text-[#F95738] hover:underline">
                      <FileText class="h-3 w-3" /> Lihat Surat Pinjam
                    </a>
                  </div>
                </td>
                <td class="px-4 py-4 text-xs font-bold text-slate-700 whitespace-nowrap">
                  <p>Pinjam: {{ formatDate(loan.borrow_date) }}</p>
                  <p :class="isOverdue(loan) ? 'text-[#F95738]' : 'text-slate-600'">Kembali: {{ formatDate(loan.due_date) }}</p>
                </td>
                <td class="px-4 py-4 text-xs font-medium text-slate-600 max-w-xs">
                  <p class="font-bold text-slate-900">{{ loan.purpose }}</p>
                  <p v-if="loan.notes" class="mt-0.5">{{ loan.notes }}</p>
                  <p v-if="loan.admin_notes" class="mt-1 font-bold text-[#F95738]">Admin: {{ loan.admin_notes }}</p>
                </td>
                <td class="px-4 py-4">
                  <StatusBadge :status="loan.status" :overdue="isOverdue(loan)" />
                  <div v-if="loan.return_condition" class="mt-1.5">
                    <StatusBadge :status="loan.return_condition" type="condition" />
                  </div>
                </td>
                <td class="px-5 py-4 text-right whitespace-nowrap">
                  <div class="inline-flex flex-wrap justify-end gap-1.5">
                    <template v-if="loan.status === 'pending'">
                      <button type="button" :disabled="actingId === loan.id" class="retro-btn bg-emerald-400 px-3 py-1.5 text-xs text-slate-900" @click="handleApprove(loan)">Setujui</button>
                      <button type="button" :disabled="actingId === loan.id" class="retro-btn bg-rose-100 px-3 py-1.5 text-xs text-[#F95738]" @click="handleReject(loan)">Tolak</button>
                    </template>
                    <template v-else-if="loan.status === 'approved'">
                      <button type="button" :disabled="actingId === loan.id" class="retro-btn bg-[#FDCB35] px-3 py-1.5 text-xs text-slate-900" @click="handleBorrow(loan)">Diambil</button>
                      <button type="button" :disabled="actingId === loan.id" class="retro-btn bg-white px-3 py-1.5 text-xs text-slate-900" @click="openReturnModal(loan)">Kembalikan</button>
                    </template>
                    <template v-else-if="loan.status === 'borrowed'">
                      <button type="button" :disabled="actingId === loan.id" class="retro-btn bg-emerald-400 px-3 py-1.5 text-xs text-slate-900" @click="openReturnModal(loan)">Dikembalikan</button>
                    </template>
                    <span v-else class="text-xs font-bold text-slate-400">Selesai</span>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </template>

    <!-- Return Condition Modal -->
    <Transition name="fade">
      <div v-if="returnModalOpen && returnTarget" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-950/55 p-0 sm:p-4 backdrop-blur-[1px]" @click.self="returnModalOpen = false">
        <div class="w-full max-w-md retro-window rounded-b-none sm:rounded-b-3xl">
          <div class="flex items-center justify-between border-b-2 border-slate-900 bg-emerald-400 px-5 py-3">
            <span class="font-mono text-xs font-extrabold tracking-widest text-slate-900 uppercase">PENGEMBALIAN</span>
            <button type="button" class="rounded-lg border-2 border-slate-900 bg-white p-1 text-slate-900" @click="returnModalOpen = false">
              <X class="h-4 w-4" />
            </button>
          </div>
          <form class="p-6 space-y-4 bg-white" @submit.prevent="submitReturn">
            <p class="text-xs font-extrabold text-slate-600 font-mono">{{ returnTarget.loan_code }}</p>
            <div>
              <label class="mb-1.5 block text-[11px] font-extrabold uppercase tracking-wider text-slate-900">Kondisi Alat Saat Dikembalikan</label>
              <select v-model="returnForm.return_condition" required class="w-full retro-input px-3.5 py-2.5 text-sm font-bold">
                <option value="good">Baik & Lengkap</option>
                <option value="fair">Cukup (Ada catatan pemakaian)</option>
                <option value="damaged">Rusak / Perlu Perbaikan</option>
              </select>
            </div>
            <div>
              <label class="mb-1.5 block text-[11px] font-extrabold uppercase tracking-wider text-slate-900">Catatan Admin (Opsional)</label>
              <textarea v-model="returnForm.admin_notes" rows="3" placeholder="Contoh: Semua baterai, kabel, dan tas lengkap." class="w-full retro-input px-3.5 py-2.5 text-sm font-medium" />
            </div>
            <div class="flex justify-end gap-2 pt-2">
              <button type="button" class="retro-btn bg-white px-4 py-2 text-sm text-slate-900" @click="returnModalOpen = false">Batal</button>
              <button type="submit" :disabled="actingId === returnTarget.id" class="retro-btn bg-emerald-400 px-5 py-2 text-sm text-slate-900">Simpan</button>
            </div>
          </form>
        </div>
      </div>
    </Transition>
  </div>
</template>

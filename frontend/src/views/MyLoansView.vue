<script setup>
import { onMounted, ref } from 'vue'
import { Calendar, MessageSquare, Package, XCircle, Building2, FileText } from 'lucide-vue-next'
import { loansApi } from '@/api/loans'
import { useCartStore } from '@/stores/cart'
import { useDialogStore } from '@/stores/dialog'
import { useToastStore } from '@/stores/toast'
import { extractErrorMessage, formatDate, isOverdue } from '@/utils/format'
import StatusBadge from '@/components/StatusBadge.vue'
import EmptyState from '@/components/EmptyState.vue'

const dialog = useDialogStore()
const toast = useToastStore()
const cartStore = useCartStore()

const tabs = [
  { value: '', label: 'Semua' },
  { value: 'pending', label: 'Menunggu' },
  { value: 'approved', label: 'Disetujui' },
  { value: 'borrowed', label: 'Dipinjam' },
  { value: 'returned', label: 'Dikembalikan' },
  { value: 'rejected', label: 'Ditolak' },
  { value: 'cancelled', label: 'Dibatalkan' },
]

const activeStatus = ref('')
const loans = ref([])
const loading = ref(true)
const cancellingId = ref(null)

function loanItemsList(loan) {
  if (Array.isArray(loan.items) && loan.items.length > 0) {
    return loan.items.map((li) => ({
      id: li.item_id,
      name: li.item?.name || 'Alat dihapus',
      quantity: li.quantity,
    }))
  }
  return [{ id: loan.item_id, name: loan.item?.name || 'Alat dihapus', quantity: loan.quantity }]
}

async function loadLoans() {
  loading.value = true
  try {
    const params = { per_page: 30 }
    if (activeStatus.value) params.status = activeStatus.value
    const { data } = await loansApi.getMyLoans(params)
    loans.value = data.data || []
  } catch (err) {
    toast.error(extractErrorMessage(err))
  } finally {
    loading.value = false
  }
}

function selectTab(status) {
  activeStatus.value = status
  loadLoans()
}

async function cancelLoan(loan) {
  const confirmed = await dialog.confirm({
    title: 'Batalkan Pengajuan?',
    message: `Pengajuan ${loan.loan_code} akan dibatalkan dan seluruh stok alat akan otomatis dikembalikan.`,
    confirmText: 'Ya, Batalkan',
    cancelText: 'Tidak',
    variant: 'warning',
  })
  if (!confirmed) return
  cancellingId.value = loan.id
  try {
    await loansApi.cancelLoan(loan.id)
    toast.success(`Pengajuan ${loan.loan_code} berhasil dibatalkan.`)
    await loadLoans()
  } catch (err) {
    toast.error(extractErrorMessage(err))
  } finally {
    cancellingId.value = null
  }
}

onMounted(loadLoans)
</script>

<template>
  <div class="mx-auto max-w-6xl px-4 py-8 sm:py-10 sm:px-6 lg:px-8">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
      <div>
        <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900">Peminjaman Saya</h1>
        <p class="mt-1 text-sm font-medium text-slate-600">Pantau status pengajuan, catatan admin, surat pinjam, dan jadwal kembali.</p>
      </div>
      <button type="button" class="retro-btn bg-[#F95738] px-4 py-2.5 text-sm text-white hover:bg-[#E54628]" @click="cartStore.openModal()">
        + Ajukan Peminjaman Baru
      </button>
    </div>

    <div class="mt-6 flex flex-nowrap items-center gap-2 overflow-x-auto no-scrollbar pb-1 sm:flex-wrap">
      <button
        v-for="tab in tabs"
        :key="tab.value"
        type="button"
        class="shrink-0 rounded-full border-2 border-slate-900 px-4 py-1.5 text-xs font-extrabold whitespace-nowrap transition"
        :class="activeStatus === tab.value ? 'bg-[#F95738] text-white shadow-[2px_2px_0_#111827]' : 'bg-white text-slate-800 hover:bg-[#FDCB35]'"
        @click="selectTab(tab.value)"
      >
        {{ tab.label }}
      </button>
    </div>

    <div v-if="loading" class="mt-6 space-y-4">
      <div v-for="n in 3" :key="n" class="h-32 animate-pulse rounded-2xl border-2 border-slate-900 bg-white/60" />
    </div>

    <div v-else-if="loans.length === 0" class="mt-6">
      <EmptyState title="Belum ada data peminjaman" description="Anda belum memiliki pengajuan peminjaman pada status ini.">
        <router-link :to="{ name: 'catalog' }" class="inline-block retro-btn bg-[#FDCB35] px-4 py-2 text-sm text-slate-900">
          Lihat Katalog Alat
        </router-link>
      </EmptyState>
    </div>

    <div v-else class="mt-6 space-y-4">
      <article v-for="loan in loans" :key="loan.id" class="retro-card p-4 sm:p-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
          <div class="flex items-start gap-3.5 min-w-0">
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border-2 border-slate-900 bg-[#FDCB35] text-slate-900 shadow-[2px_2px_0_#111827]">
              <Package class="h-5 w-5" />
            </div>
            <div class="min-w-0 flex-1">
              <div class="flex flex-wrap items-center gap-2">
                <span class="font-mono text-xs font-extrabold text-slate-600">{{ loan.loan_code }}</span>
                <StatusBadge :status="loan.status" :overdue="isOverdue(loan)" />
                <span v-if="loan.borrower_type === 'external'" class="inline-flex items-center gap-1 rounded-full border-2 border-slate-900 bg-purple-300 px-2.5 py-0.5 text-[11px] font-extrabold text-slate-900">
                  <Building2 class="h-3 w-3" />
                  {{ loan.institution_name || 'Lembaga Luar' }}
                </span>
              </div>

              <ul class="mt-2.5 space-y-1">
                <li v-for="li in loanItemsList(loan)" :key="li.id" class="flex items-center gap-2 text-sm font-extrabold text-slate-900">
                  <router-link :to="{ name: 'item-detail', params: { id: li.id } }" class="hover:text-[#F95738] transition">
                    {{ li.name }}
                  </router-link>
                  <span class="rounded-md border-2 border-slate-900 bg-[#F9F6EE] px-1.5 py-0.5 text-[11px] font-extrabold text-slate-900">×{{ li.quantity }}</span>
                </li>
              </ul>

              <p class="text-xs font-medium text-slate-600 mt-1.5">
                Keperluan: <span class="text-slate-900 font-bold">{{ loan.purpose }}</span>
              </p>

              <a
                v-if="loan.letter_url"
                :href="loan.letter_url"
                target="_blank"
                rel="noopener"
                class="mt-2.5 inline-flex items-center gap-1.5 retro-btn bg-white px-2.5 py-1 text-xs text-slate-900 hover:bg-[#FDCB35]"
              >
                <FileText class="h-3.5 w-3.5 text-[#F95738]" />
                Lihat Surat Pinjam
              </a>
            </div>
          </div>

          <div class="flex flex-col items-start sm:items-end gap-2.5 shrink-0">
            <div class="inline-flex items-center gap-1.5 rounded-xl border-2 border-slate-900 bg-[#F9F6EE] px-3 py-1.5 text-xs font-extrabold text-slate-900">
              <Calendar class="h-3.5 w-3.5" />
              {{ formatDate(loan.borrow_date) }} — {{ formatDate(loan.due_date) }}
            </div>

            <button
              v-if="loan.status === 'pending'"
              type="button"
              :disabled="cancellingId === loan.id"
              class="inline-flex w-full sm:w-auto items-center justify-center gap-1.5 retro-btn bg-rose-100 px-3 py-2 sm:py-1.5 text-xs text-[#F95738]"
              @click="cancelLoan(loan)"
            >
              <XCircle class="h-3.5 w-3.5" />
              {{ cancellingId === loan.id ? 'Membatalkan...' : 'Batalkan Pengajuan' }}
            </button>
          </div>
        </div>

        <div v-if="loan.notes || loan.admin_notes || loan.return_condition" class="mt-4 pt-4 border-t-2 border-slate-900/10 grid gap-3 sm:grid-cols-2">
          <div v-if="loan.notes" class="text-xs font-medium text-slate-600">
            <span class="font-extrabold text-slate-900">Catatan Anda:</span> {{ loan.notes }}
          </div>
          <div v-if="loan.admin_notes" class="flex items-start gap-2 rounded-xl border-2 border-slate-900 bg-[#FDCB35]/30 px-3 py-2 text-xs font-bold text-slate-900">
            <MessageSquare class="h-4 w-4 shrink-0 mt-0.5" />
            <div><span class="font-extrabold">Catatan Admin:</span> {{ loan.admin_notes }}</div>
          </div>
          <div v-if="loan.return_condition" class="flex items-center gap-2 text-xs font-bold text-slate-700">
            <span>Kondisi Pengembalian:</span>
            <StatusBadge :status="loan.return_condition" type="condition" />
          </div>
        </div>
      </article>
    </div>
  </div>
</template>

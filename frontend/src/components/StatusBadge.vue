<script setup>
import { computed } from 'vue'

const props = defineProps({
  status: {
    type: String,
    required: true,
  },
  type: {
    type: String,
    default: 'loan',
  },
  overdue: {
    type: Boolean,
    default: false,
  },
})

const badge = computed(() => {
  if (props.type === 'loan') {
    if (props.overdue) {
      return { label: 'Terlambat', classes: 'bg-rose-500 text-white' }
    }
    const map = {
      pending: { label: 'Menunggu', classes: 'bg-[#FDCB35] text-slate-900' },
      approved: { label: 'Disetujui', classes: 'bg-sky-300 text-slate-900' },
      borrowed: { label: 'Dipinjam', classes: 'bg-[#F95738] text-white' },
      returned: { label: 'Dikembalikan', classes: 'bg-emerald-400 text-slate-900' },
      rejected: { label: 'Ditolak', classes: 'bg-rose-500 text-white' },
      cancelled: { label: 'Dibatalkan', classes: 'bg-slate-200 text-slate-800' },
    }
    return map[props.status] || { label: props.status, classes: 'bg-slate-200 text-slate-800' }
  }

  if (props.type === 'condition') {
    const map = {
      good: { label: 'Baik', classes: 'bg-emerald-300 text-slate-900' },
      fair: { label: 'Cukup', classes: 'bg-[#FDCB35] text-slate-900' },
      maintenance: { label: 'Perawatan', classes: 'bg-[#F95738] text-white' },
      damaged: { label: 'Rusak', classes: 'bg-rose-500 text-white' },
    }
    return map[props.status] || { label: props.status, classes: 'bg-slate-200 text-slate-800' }
  }

  if (props.type === 'role') {
    return props.status === 'admin'
      ? { label: 'Admin', classes: 'bg-[#F95738] text-white' }
      : { label: 'Anggota', classes: 'bg-[#FDCB35] text-slate-900' }
  }

  return props.status === 'active'
    ? { label: 'Aktif', classes: 'bg-emerald-300 text-slate-900' }
    : { label: 'Nonaktif', classes: 'bg-slate-200 text-slate-700' }
})
</script>

<template>
  <span
    class="inline-flex items-center gap-1.5 rounded-full border-2 border-slate-900 px-2.5 py-0.5 text-[11px] font-extrabold whitespace-nowrap shadow-[1.5px_1.5px_0_#111827]"
    :class="badge.classes"
  >
    {{ badge.label }}
  </span>
</template>

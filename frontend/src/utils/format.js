export function formatDate(value) {
  if (!value) return '-'
  const date = new Date(value.length === 10 ? `${value}T00:00:00` : value)
  if (Number.isNaN(date.getTime())) return value
  return new Intl.DateTimeFormat('id-ID', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
  }).format(date)
}

export function todayInput() {
  const now = new Date()
  const y = now.getFullYear()
  const m = String(now.getMonth() + 1).padStart(2, '0')
  const d = String(now.getDate()).padStart(2, '0')
  return `${y}-${m}-${d}`
}

export function addDaysInput(days) {
  const date = new Date()
  date.setDate(date.getDate() + days)
  const y = date.getFullYear()
  const m = String(date.getMonth() + 1).padStart(2, '0')
  const d = String(date.getDate()).padStart(2, '0')
  return `${y}-${m}-${d}`
}

export function extractErrorMessage(err, fallback = 'Terjadi kesalahan. Silakan coba lagi.') {
  const data = err?.response?.data
  if (data?.errors) {
    const firstKey = Object.keys(data.errors)[0]
    if (firstKey && data.errors[firstKey]?.[0]) {
      return data.errors[firstKey][0]
    }
  }
  return data?.message || err?.message || fallback
}

export function isOverdue(loan) {
  if (!loan || loan.status !== 'borrowed' || !loan.due_date) return false
  return loan.due_date < todayInput()
}

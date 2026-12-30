import { defineStore } from 'pinia'
import { computed, ref, watch } from 'vue'

const CART_KEY = 'ibbien_media_cart'

function loadPersisted() {
  try {
    const raw = localStorage.getItem(CART_KEY)
    const parsed = raw ? JSON.parse(raw) : []
    return Array.isArray(parsed) ? parsed.filter((e) => e?.item?.id && e?.quantity > 0) : []
  } catch {
    return []
  }
}

export const useCartStore = defineStore('cart', () => {
  const items = ref(loadPersisted())
  const modalOpen = ref(false)
  const lastSubmittedAt = ref(0)

  watch(
    items,
    (val) => {
      try {
        localStorage.setItem(CART_KEY, JSON.stringify(val))
      } catch {
        // Ignore storage quota errors
      }
    },
    { deep: true },
  )

  const itemCount = computed(() => items.value.length)
  const totalUnits = computed(() => items.value.reduce((sum, entry) => sum + Number(entry.quantity || 0), 0))

  function hasItem(itemId) {
    return items.value.some((entry) => entry.item.id === itemId)
  }

  function addItem(item, qty = 1) {
    if (!item || !item.id || item.stock_available <= 0 || item.condition === 'maintenance') {
      return false
    }
    const existing = items.value.find((entry) => entry.item.id === item.id)
    if (existing) {
      existing.item = item
      existing.quantity = Math.min(item.stock_available, existing.quantity + qty)
    } else {
      items.value.push({
        item,
        quantity: Math.min(item.stock_available, Math.max(1, qty)),
      })
    }
    return true
  }

  function updateQuantity(itemId, qty) {
    const entry = items.value.find((e) => e.item.id === itemId)
    if (!entry) return
    const max = entry.item.stock_available || 1
    entry.quantity = Math.max(1, Math.min(max, Number(qty) || 1))
  }

  function removeItem(itemId) {
    items.value = items.value.filter((e) => e.item.id !== itemId)
  }

  function clear() {
    items.value = []
  }

  function openModal(initialItem = null) {
    if (initialItem) {
      addItem(initialItem, 1)
    }
    modalOpen.value = true
  }

  function closeModal() {
    modalOpen.value = false
  }

  function markSubmitted() {
    lastSubmittedAt.value = Date.now()
  }

  return {
    items,
    modalOpen,
    lastSubmittedAt,
    itemCount,
    totalUnits,
    hasItem,
    addItem,
    updateQuantity,
    removeItem,
    clear,
    openModal,
    closeModal,
    markSubmitted,
  }
})

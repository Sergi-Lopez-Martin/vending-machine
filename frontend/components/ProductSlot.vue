<script setup lang="ts">
// One product behind the glass: icon, name, price, stock, and a buy button whose
// label reflects what the customer can do right now. The backend still enforces
// every rule — the "NEED" and "SOLD OUT" states are display hints only.
const props = defineProps<{
  product: ProductState
  creditInCents: number
  disabled?: boolean
}>()

const emit = defineEmits<{ purchase: [] }>()

const ICONS: Record<string, string> = { WATER: '💧', JUICE: '🧃', SODA: '🥤' }

const soldOut = computed(() => props.product.stock === 0)
const missing = computed(() => props.product.priceInCents - props.creditInCents)
const canBuy = computed(() => !props.disabled && !soldOut.value && missing.value <= 0)

const label = computed(() => {
  if (soldOut.value) {
    return 'SOLD OUT'
  }

  if (missing.value > 0) {
    return `NEED ${formatCredit(missing.value)}`
  }

  return 'PUSH'
})
</script>

<template>
  <div class="slot" :class="{ 'is-out': soldOut }">
    <div class="window">
      <span class="icon pixel-emoji" aria-hidden="true">{{ ICONS[product.selector] ?? '🥫' }}</span>
    </div>
    <p class="name">{{ product.selector }}</p>
    <p class="meta">
      <span class="price">{{ formatCredit(product.priceInCents) }}</span>
      <span class="stock">×{{ product.stock }}</span>
    </p>
    <button
      class="buy"
      :class="{ ready: canBuy }"
      :disabled="!canBuy"
      :aria-label="canBuy ? `Buy ${product.selector}` : `${product.selector}: ${label}`"
      @click="emit('purchase')"
    >
      {{ label }}
    </button>
  </div>
</template>

<style scoped>
.slot {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 6px;
  padding: 9px;
  text-align: center;
  background: var(--slot);
  border: 3px solid var(--slot-dark);
  box-shadow: inset 0 0 0 2px var(--slot-light);
}

.slot.is-out {
  filter: saturate(0.6) brightness(0.85);
}

.window {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 100%;
  aspect-ratio: 6 / 5;
  background: linear-gradient(160deg, var(--window) 0%, var(--window-dark) 100%);
  border: 3px solid #6a7681;
  box-shadow: inset 0 0 0 2px #eef3f6;
}

.icon {
  font-size: 32px;
  line-height: 1;
}

.name {
  font-size: 10px;
  color: var(--amber);
}

.meta {
  display: flex;
  align-items: baseline;
  gap: 8px;
  font-family: var(--font-term);
  font-size: 16px;
}

.price {
  color: var(--amber);
}

.stock {
  color: var(--muted);
}

.buy {
  width: 100%;
  padding: 7px 4px;
  font-size: 8px;
  line-height: 1.5;
  color: var(--muted);
  background: var(--slot-dark);
  border: 3px solid #050c14;
  box-shadow: inset 0 3px 6px rgba(0, 0, 0, 0.6);
  transition: transform 0.06s ease, box-shadow 0.06s ease;
}

.buy.ready {
  color: #3a2600;
  background: var(--amber);
  box-shadow: 0 4px 0 var(--amber-dark);
}

.buy.ready:active {
  transform: translateY(3px);
  box-shadow: 0 1px 0 var(--amber-dark);
}

@media (max-width: 480px) {
  .icon {
    font-size: 30px;
  }

  .meta {
    font-size: 16px;
  }
}
</style>

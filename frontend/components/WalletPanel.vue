<script setup lang="ts">
// The customer's coin purse. Renders one CoinButton per denomination and reports
// the chosen coin (or a refill) upward; it holds no wallet logic of its own.
defineProps<{
  coins: Record<CoinValue, number>
  total: number
}>()

const emit = defineEmits<{
  insert: [value: CoinValue]
  refill: []
}>()

// Low to high, matching how coins read on the panel.
const order = [...COIN_VALUES].sort((a, b) => a - b) as CoinValue[]
</script>

<template>
  <section class="wallet" aria-label="Wallet">
    <header class="head">
      <span class="title"><span class="pixel-emoji" aria-hidden="true">👛</span> WALLET</span>
      <span class="total">{{ formatCredit(total) }}</span>
    </header>
    <p class="hint">Press a coin to insert it</p>
    <div class="grid">
      <CoinButton
        v-for="value in order"
        :key="value"
        :value-in-cents="value"
        :count="coins[value]"
        @insert="emit('insert', value)"
      />
    </div>
    <button class="refill" @click="emit('refill')">↻ REFILL WALLET</button>
  </section>
</template>

<style scoped>
.wallet {
  padding: 13px;
  background: var(--wallet);
  border: 5px solid var(--wallet-dark);
  box-shadow: inset 0 0 0 3px var(--wallet-light), 0 10px 0 rgba(0, 0, 0, 0.35);
}

.head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  margin-bottom: 8px;
}

.title {
  font-size: 12px;
  color: var(--cream);
}

.total {
  font-size: 14px;
  color: var(--amber);
}

.hint {
  margin-bottom: 10px;
  font-family: var(--font-term);
  font-size: 16px;
  color: #cbb48f;
}

.grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 9px;
  margin-bottom: 12px;
}

.refill {
  width: 100%;
  padding: 10px;
  font-size: 9px;
  letter-spacing: 1px;
  color: var(--cream);
  background: var(--wallet-light);
  border: 3px solid var(--wallet-dark);
  box-shadow: 0 4px 0 var(--wallet-dark);
  transition: transform 0.06s ease, box-shadow 0.06s ease;
}

.refill:active {
  transform: translateY(3px);
  box-shadow: 0 1px 0 var(--wallet-dark);
}
</style>

<script setup lang="ts">
// A single coin in the wallet: press it to insert one into the machine. Disabled
// when none of that denomination are left.
const props = defineProps<{
  valueInCents: number
  count: number
  disabled?: boolean
}>()

const emit = defineEmits<{ insert: [] }>()
</script>

<template>
  <button
    class="coin"
    :disabled="disabled || count === 0"
    :aria-label="`Insert ${formatCredit(valueInCents)} coin, ${count} left`"
    @click="emit('insert')"
  >
    <span class="denom">{{ formatCredit(valueInCents) }}</span>
    <span class="count">×{{ count }}</span>
  </button>
</template>

<style scoped>
.coin {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 6px;
  padding: 11px 6px 9px;
  color: #4a3400;
  background: radial-gradient(120% 80% at 50% 22%, #f6d873 0%, var(--coin) 45%, #d3a933 100%);
  border: 3px solid var(--coin-dark);
  border-radius: 42% / 32%;
  box-shadow: 0 6px 0 var(--coin-dark), 0 9px 0 #7a5713;
  text-shadow: 0 1px 0 rgba(255, 255, 255, 0.4);
  transition: transform 0.06s ease, box-shadow 0.06s ease;
}

.coin:active {
  transform: translateY(4px);
  box-shadow: 0 2px 0 var(--coin-dark), 0 4px 0 #7a5713;
}

.coin:disabled {
  filter: grayscale(0.7) brightness(0.7);
  box-shadow: 0 4px 0 #5c4a1e;
}

.denom {
  font-size: 11px;
}

.count {
  font-size: 9px;
  opacity: 0.85;
}
</style>

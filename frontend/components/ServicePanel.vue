<script setup lang="ts">
// The technician's panel, shown as a drawer over the machine. It edits a local
// copy of the change inventory and stock and emits the whole set on apply; it
// makes no decisions about what those values mean.
const props = defineProps<{
  coinValues: readonly number[]
  products: ProductState[]
  coinInventory: Record<string, number>
  stock: Record<string, number>
}>()

const emit = defineEmits<{
  apply: [coins: Record<string, number>, stock: Record<string, number>]
  close: []
}>()

const form = reactive<{ coins: Record<string, number>, stock: Record<string, number> }>({
  coins: { ...props.coinInventory },
  stock: { ...props.stock },
})

function onSubmit(): void {
  emit('apply', { ...form.coins }, { ...form.stock })
}
</script>

<template>
  <div class="overlay" @click.self="emit('close')">
    <section class="panel" role="dialog" aria-label="Service">
      <header class="head">
        <span class="title">SERVICE</span>
        <button class="close" aria-label="Close service" @click="emit('close')">✕</button>
      </header>

      <form @submit.prevent="onSubmit">
        <fieldset>
          <legend>Change inventory</legend>
          <label v-for="value in coinValues" :key="value">
            <span>{{ formatCredit(value) }}</span>
            <input v-model.number="form.coins[value]" type="number" min="0">
          </label>
        </fieldset>

        <fieldset>
          <legend>Stock</legend>
          <label v-for="product in products" :key="product.selector">
            <span>{{ product.selector }}</span>
            <input v-model.number="form.stock[product.selector]" type="number" min="0">
          </label>
        </fieldset>

        <button class="apply" type="submit">APPLY SERVICE</button>
      </form>
    </section>
  </div>
</template>

<style scoped>
.overlay {
  position: fixed;
  inset: 0;
  z-index: 10;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 20px;
  background: rgba(6, 8, 18, 0.82);
}

.panel {
  width: min(460px, 100%);
  max-height: 90vh;
  overflow-y: auto;
  padding: 22px;
  background: var(--cabinet);
  border: 6px solid var(--cabinet-dark);
  box-shadow: inset 0 0 0 4px var(--cabinet-light), 0 16px 44px rgba(0, 0, 0, 0.6);
}

.head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 18px;
}

.title {
  font-size: 14px;
  letter-spacing: 2px;
  color: var(--cream);
}

.close {
  padding: 6px 10px;
  font-size: 12px;
  color: var(--cream);
  background: var(--cabinet-dark);
  border: 2px solid #000;
}

fieldset {
  margin-bottom: 16px;
  padding: 14px;
  background: rgba(0, 0, 0, 0.22);
  border: 3px solid var(--cabinet-dark);
}

legend {
  padding: 0 6px;
  font-size: 10px;
  color: var(--amber);
}

label {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin: 10px 0;
  font-size: 11px;
  color: var(--cream);
}

input {
  width: 92px;
  padding: 8px;
  font-size: 20px;
  text-align: right;
  color: var(--phosphor);
  background: var(--display-bg);
  border: 2px solid #000;
}

.apply {
  width: 100%;
  padding: 14px;
  font-size: 11px;
  letter-spacing: 1px;
  color: #3a2600;
  background: var(--amber);
  border: 3px solid var(--amber-dark);
  box-shadow: 0 4px 0 var(--amber-dark);
  transition: transform 0.06s ease, box-shadow 0.06s ease;
}

.apply:active {
  transform: translateY(3px);
  box-shadow: 0 1px 0 var(--amber-dark);
}
</style>

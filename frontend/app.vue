<script setup lang="ts">
// Wires the wallet to the machine: coins leave the wallet into the slot, and
// change or refunds drop back into it. No business logic lives here.
const { machine, tray, message, refresh, insertCoin, purchase, returnCoins, service } = useVendingMachine()
const { coins: walletCoins, total: walletTotal, take, receive, refill } = useWallet()

const serviceForm = reactive<{ coins: Record<string, number>, stock: Record<string, number> }>({
  coins: {},
  stock: {},
})

onMounted(refresh)

// Seed the service form from the machine once its state first arrives, so the
// technician edits current values instead of typing everything from scratch.
watch(machine, (state) => {
  if (state === null) {
    return
  }

  Object.assign(serviceForm.coins, state.coinInventory)

  for (const product of state.products) {
    serviceForm.stock[product.selector] = product.stock
  }
}, { once: true })

async function onInsertCoin(value: CoinValue): Promise<void> {
  if (!take(value)) {
    return
  }

  if (!await insertCoin(value)) {
    receive([value])
  }
}

async function onPurchase(selector: string): Promise<void> {
  const result = await purchase(selector)

  if (result !== null) {
    receive(result.changeInCents)
  }
}

async function onReturnCoins(): Promise<void> {
  receive(await returnCoins())
}

async function onService(): Promise<void> {
  await service(serviceForm.coins, serviceForm.stock)
}

function formatAmount(cents: number): string {
  return `${(cents / 100).toFixed(2)} cr`
}
</script>

<template>
  <main>
    <h1>Vending Machine</h1>

    <section aria-label="Machine">
      <h2>Machine</h2>
      <p>Display: <strong>{{ message }}</strong></p>
      <p>Credit: {{ formatAmount(machine?.creditInCents ?? 0) }}</p>

      <ul>
        <li v-for="product in machine?.products ?? []" :key="product.selector">
          <button :disabled="product.stock === 0" @click="onPurchase(product.selector)">
            GET-{{ product.selector }}
          </button>
          {{ formatAmount(product.priceInCents) }} — stock: {{ product.stock }}
        </li>
      </ul>

      <button @click="onReturnCoins">RETURN-COIN</button>

      <h3>Tray</h3>
      <ul>
        <li v-for="(item, index) in tray" :key="index">
          {{ item.product }}
          <template v-if="item.changeInCents.length > 0">
            + change: {{ item.changeInCents.map(formatAmount).join(', ') }}
          </template>
        </li>
      </ul>
    </section>

    <section aria-label="Wallet">
      <h2>Wallet</h2>
      <ul>
        <li v-for="value in COIN_VALUES" :key="value">
          <button :disabled="walletCoins[value] === 0" @click="onInsertCoin(value)">
            Insert {{ formatAmount(value) }}
          </button>
          × {{ walletCoins[value] }}
        </li>
      </ul>
      <p>Total: {{ formatAmount(walletTotal) }}</p>
      <button @click="refill">Refill wallet</button>
    </section>

    <section aria-label="Service">
      <h2>Service</h2>
      <form @submit.prevent="onService">
        <fieldset>
          <legend>Coin inventory</legend>
          <label v-for="value in COIN_VALUES" :key="value">
            {{ formatAmount(value) }}
            <input v-model.number="serviceForm.coins[value]" type="number" min="0">
          </label>
        </fieldset>
        <fieldset>
          <legend>Stock</legend>
          <label v-for="product in machine?.products ?? []" :key="product.selector">
            {{ product.selector }}
            <input v-model.number="serviceForm.stock[product.selector]" type="number" min="0">
          </label>
        </fieldset>
        <button type="submit">Apply service</button>
      </form>
    </section>
  </main>
</template>

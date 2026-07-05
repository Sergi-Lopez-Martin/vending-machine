<script setup lang="ts">
// Composition root: wires the wallet to the machine and lays out the pixel-art
// cabinet. Coins leave the wallet into the slot; change and refunds drop back
// into it. No business logic lives here.
const { machine, tray, message, refresh, insertCoin, purchase, returnCoins, service } = useVendingMachine()
const { coins: walletCoins, total: walletTotal, take, receive, refill } = useWallet()

const showService = ref(false)

onMounted(refresh)

const products = computed<ProductState[]>(() => machine.value?.products ?? [])
const creditInCents = computed(() => machine.value?.creditInCents ?? 0)
const coinInventory = computed<Record<string, number>>(() => machine.value?.coinInventory ?? {})
const stockBySelector = computed<Record<string, number>>(() =>
  Object.fromEntries(products.value.map(product => [product.selector, product.stock])),
)
const backpack = computed(() => tray.value.map(item => item.product))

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

async function onService(coins: Record<string, number>, stock: Record<string, number>): Promise<void> {
  if (await service(coins, stock)) {
    showService.value = false
  }
}
</script>

<template>
  <div class="page">
    <header class="masthead">
      <h1 class="title">RETRO VENDING</h1>
    </header>

    <main class="layout">
      <section class="cabinet" aria-label="Vending machine">
        <MachineDisplay :message="message" :credit-in-cents="creditInCents" />

        <div class="products">
          <ProductSlot
            v-for="product in products"
            :key="product.selector"
            :product="product"
            :credit-in-cents="creditInCents"
            @purchase="onPurchase(product.selector)"
          />
        </div>

        <Tray :items="tray" />

        <div class="controls">
          <button class="btn return" @click="onReturnCoins">RETURN COIN</button>
          <button class="btn service" @click="showService = true">SERVICE</button>
        </div>
      </section>

      <aside class="sidebar">
        <WalletPanel
          :coins="walletCoins"
          :total="walletTotal"
          @insert="onInsertCoin"
          @refill="refill"
        />
        <Backpack :items="backpack" />
      </aside>
    </main>

    <footer class="footer">Vending machine · Nuxt + Laravel · press a coin to start</footer>

    <ServicePanel
      v-if="showService"
      :coin-values="COIN_VALUES"
      :products="products"
      :coin-inventory="coinInventory"
      :stock="stockBySelector"
      @apply="onService"
      @close="showService = false"
    />
  </div>
</template>

<style scoped>
.page {
  min-height: 100vh;
}

.masthead {
  padding: 14px 20px 36px;
  text-align: center;
}

.title {
  font-size: clamp(22px, 4.5vw, 38px);
  letter-spacing: 2px;
  color: var(--amber);
  text-shadow: 3px 3px 0 var(--cabinet), 6px 6px 0 var(--cabinet-darker);
}

.layout {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 300px;
  gap: 28px;
  align-items: start;
  max-width: 900px;
  margin: 0 auto;
  padding: 0 20px 20px;
}

.cabinet {
  display: flex;
  flex-direction: column;
  gap: 11px;
  padding: 14px;
  background: var(--cabinet);
  border: 6px solid var(--cabinet-dark);
  box-shadow:
    inset 0 0 0 5px var(--cabinet-light),
    inset 0 0 0 11px var(--cabinet),
    0 10px 0 var(--cabinet-darker),
    0 16px 34px rgba(70, 20, 15, 0.4);
}

.products {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 10px;
}

.controls {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 10px;
}

.btn {
  padding: 12px;
  font-size: 10px;
  letter-spacing: 1px;
  border: 3px solid #000;
  box-shadow: 0 5px 0 rgba(0, 0, 0, 0.5);
  transition: transform 0.06s ease, box-shadow 0.06s ease;
}

.btn:active {
  transform: translateY(3px);
  box-shadow: 0 2px 0 rgba(0, 0, 0, 0.5);
}

.btn.return {
  color: #3a2600;
  background: var(--amber);
}

.btn.service {
  color: var(--cream);
  background: #3a3f47;
}

.sidebar {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.footer {
  margin-top: 18px;
  padding: 12px;
  font-family: var(--font-term);
  font-size: 16px;
  text-align: center;
  color: var(--page-ink);
}

@media (max-width: 880px) {
  .layout {
    grid-template-columns: 1fr;
  }
}
</style>

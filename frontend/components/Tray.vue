<script setup lang="ts">
// The dispense tray: what the machine has dropped out so far, newest first,
// each with any change that came with it.
const props = defineProps<{ items: PurchaseResult[] }>()

const ICONS: Record<string, string> = { WATER: '💧', JUICE: '🧃', SODA: '🥤' }

const dispensed = computed(() => props.items.map((item, index) => ({ item, index })).reverse())
</script>

<template>
  <div class="tray">
    <p class="label">TRAY</p>
    <div class="mouth">
      <p v-if="dispensed.length === 0" class="empty">— empty —</p>
      <ul v-else class="list">
        <li v-for="{ item, index } in dispensed" :key="index" class="item">
          <span class="pixel-emoji" aria-hidden="true">{{ ICONS[item.product] ?? '🥫' }}</span>
          <span class="pname">{{ item.product }}</span>
          <span v-if="item.changeInCents.length > 0" class="change">
            + {{ item.changeInCents.map(formatCredit).join(', ') }}
          </span>
        </li>
      </ul>
    </div>
  </div>
</template>

<style scoped>
.tray {
  padding: 10px;
  background: var(--ink);
  border: 4px solid #000;
  box-shadow: inset 0 0 0 3px #23262e;
}

.label {
  margin-bottom: 8px;
  font-size: 10px;
  letter-spacing: 3px;
  color: var(--muted);
}

.mouth {
  display: flex;
  align-items: center;
  min-height: 44px;
  padding: 11px;
  background: var(--ink-deep);
  border: 3px solid #000;
  box-shadow: inset 0 4px 14px rgba(0, 0, 0, 0.85);
}

.empty {
  font-family: var(--font-term);
  font-size: 16px;
  color: var(--muted);
}

.list {
  display: flex;
  flex-direction: column;
  gap: 8px;
  width: 100%;
  list-style: none;
}

.item {
  display: flex;
  align-items: center;
  gap: 10px;
  font-family: var(--font-term);
  font-size: 16px;
}

.item .pixel-emoji {
  font-size: 20px;
}

.pname {
  color: var(--cream);
}

.change {
  color: var(--phosphor);
}
</style>
